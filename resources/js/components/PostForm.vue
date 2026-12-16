<script setup>
import { ImagePlus, Send, X } from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { useFormValidation } from '../composables/useFormValidation';
import { useNotificationStore } from '../stores/notification';
import { fileSize, maxLength, required } from '../utils/validationRules';

const props = defineProps({ post: { type: Object, default: null } });
const emit = defineEmits(['closeDialog', 'postSaved']);
const notifications = useNotificationStore();
const form = reactive({
  content: props.post?.content || '',
});
const { formElement, validateForm } = useFormValidation(form);
const existingImages = ref([...(props.post?.images || [])]);
const removedImageIds = ref([]);
const newImages = ref([]);
const imageInput = ref(null);
const disablePost = ref(false);
const isUpdate = computed(() => Boolean(props.post));
const charsEntered = computed(() => form.content.length);
const charsTotal = 150;
const maxImages = 10;
const imageCount = computed(() => existingImages.value.length + newImages.value.length);

function clearForm() {
  form.content = '';
  newImages.value.forEach(image => URL.revokeObjectURL(image.preview));
  newImages.value = [];
  existingImages.value = [];
  removedImageIds.value = [];

  if (imageInput.value) {
    imageInput.value.value = '';
  }
}

function onChange(event) {
  for (const file of event.target.files) {
    if (imageCount.value >= maxImages) {
      notifications.error(`A post can have at most ${maxImages} images.`);
      break;
    }

    const sizeError = fileSize(5_000_000, 'Image file size must be less than 5 MB.')(file);

    if (!file.size || sizeError !== true) {
      notifications.error(file.size ? sizeError : 'Image cannot be empty.');
      continue;
    }

    newImages.value.push({ file, preview: URL.createObjectURL(file) });
  }

  event.target.value = '';
}

function handleFileImport() {
  imageInput.value?.click();
}

function removeExistingImage(image) {
  removedImageIds.value.push(image.id);
  existingImages.value = existingImages.value.filter(item => item.id !== image.id);
}

function removeNewImage(index) {
  URL.revokeObjectURL(newImages.value[index].preview);
  newImages.value.splice(index, 1);
}

onBeforeUnmount(() => {
  newImages.value.forEach(image => URL.revokeObjectURL(image.preview));
});

async function savePost() {
  if (imageCount.value > maxImages) {
    notifications.error(`A post can have at most ${maxImages} images.`);
    return;
  }

  const validationRules = {
    content: [required(), maxLength(150)],
  };

  if (!validateForm(validationRules)) {
    return;
  }

  disablePost.value = true;

  try {
    const data = new FormData();

    data.append('content', form.content);

    newImages.value.forEach(image => data.append('images[]', image.file));

    if (isUpdate.value) {
      data.append('_method', 'PUT');
      removedImageIds.value.forEach(id => data.append('removed_image_ids[]', id));
    }

    const response = await axios.post('/api/posts' + (isUpdate.value ? `/${props.post.id}` : ''), data);

    notifications.success((isUpdate.value ? 'Edit' : 'Create') + ' post successful!');
    clearForm();
    emit('closeDialog');
    emit('postSaved', response.data.data);
  } catch (error) {
    notifications.error(error.response?.data || 'Could not save your post. Please try again.');
  } finally {
    disablePost.value = false;
  }
}
</script>

<template>
  <form ref="formElement" class="w-full bg-white p-4 sm:p-5" @submit.prevent="savePost">
    <label class="sr-only" for="post-content">What's on your mind?</label>
    <textarea id="post-content" v-model="form.content" name="content" maxlength="150" rows="3"
      placeholder="What's on your mind?"
      class="min-h-24 w-full resize-y border-0 bg-transparent p-0 text-base leading-6 text-[var(--color-ink)] outline-none placeholder:text-[var(--color-muted)] focus:ring-0"></textarea>
    <div class="mt-2 flex items-center justify-between border-t border-[var(--color-line)] pt-3">
      <div class="flex items-center gap-2">
        <input ref="imageInput" class="sr-only" type="file" name="images"
          accept="image/jpeg, image/png, image/webp" multiple @change="onChange" />
        <button type="button"
          class="inline-flex h-9 items-center gap-2 rounded-full px-3 text-sm font-semibold text-[var(--color-brand)] hover:bg-[var(--color-highlight)] disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="imageCount >= maxImages" @click="handleFileImport">
          <ImagePlus :size="17" aria-hidden="true" /> Add image
        </button>
        <span class="text-xs tabular-nums text-[var(--color-muted)]">{{ imageCount }}/{{ maxImages }} images</span>
        <span class="text-xs tabular-nums text-[var(--color-muted)]">{{ charsEntered }}/{{ charsTotal }}</span>
      </div>
      <div class="flex items-center gap-2">
        <button v-if="isUpdate" type="button"
          class="h-9 rounded-full px-3 text-sm font-semibold text-[var(--color-muted)] hover:bg-[var(--color-canvas)]"
          @click="$emit('closeDialog')">Cancel</button>
        <button type="submit"
          class="inline-flex h-9 items-center gap-2 rounded-full bg-[var(--color-brand)] px-4 text-sm font-bold text-white transition hover:bg-[var(--color-brand-dark)] disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="disablePost">
          <Send :size="15" aria-hidden="true" /> {{ isUpdate ? 'Save' : 'Post' }}
        </button>
      </div>
    </div>
    <div v-if="existingImages.length || newImages.length" class="mt-4 grid grid-cols-2 gap-2">
      <div v-for="image in existingImages" :key="image.id" class="relative overflow-hidden rounded-2xl border border-[var(--color-line)] bg-[var(--color-canvas)]">
        <img class="h-40 w-full object-contain" :src="image.public_image_path" alt="Existing post image" />
        <button type="button" class="absolute right-2 top-2 grid size-8 place-items-center rounded-full bg-white/90 text-[var(--color-ink)] shadow" aria-label="Remove existing image" @click="removeExistingImage(image)">
          <X :size="16" aria-hidden="true" />
        </button>
      </div>
      <div v-for="(image, index) in newImages" :key="image.preview" class="relative overflow-hidden rounded-2xl border border-[var(--color-line)] bg-[var(--color-canvas)]">
        <img class="h-40 w-full object-contain" :src="image.preview" alt="New post image preview" />
        <button type="button" class="absolute right-2 top-2 grid size-8 place-items-center rounded-full bg-white/90 text-[var(--color-ink)] shadow" aria-label="Remove new image" @click="removeNewImage(index)">
          <X :size="16" aria-hidden="true" />
        </button>
      </div>
    </div>
  </form>
</template>
