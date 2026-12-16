<script setup>
import { LightGallery } from '@lightgallery/vue';
import { JustifiedGrid } from '@lightgallery/vue/plugins/justified';
import Thumbnail from '@lightgallery/vue/plugins/thumbnail';
import { computed, ref } from 'vue';
import 'lightgallery/css/lightgallery.css';
import 'lightgallery/css/lg-justified.css';
import 'lightgallery/css/lg-thumbnail.css';

const props = defineProps({
  images: { type: Array, required: true },
  justified: { type: Boolean, default: false },
});

const isOpen = ref(false);
const activeIndex = ref(0);
const slides = computed(() => props.images.map(image => ({
  src: image.public_image_path,
  thumb: image.public_image_path,
  alt: image.alt || 'Post image',
})));
const gridKey = computed(() => JSON.stringify(props.images.map(image => [image.id, image.public_image_path])));

function openImage(index) {
  activeIndex.value = index;
  isOpen.value = true;
}
</script>

<template>
  <div>
    <JustifiedGrid v-if="justified" :key="gridKey" :row-height="180" :gap="4" last-row="justify" :max-scale="3">
      <button v-for="(image, index) in images" :key="image.id || image.public_image_path" type="button"
        class="focus-visible:outline focus-visible:outline-2 focus-visible:outline-[var(--color-brand)]"
        :aria-label="`View image ${index + 1} of ${images.length}`" @click="openImage(index)">
        <img :src="image.public_image_path" :alt="image.alt || 'Image attached to post'" loading="lazy" />
      </button>
    </JustifiedGrid>
    <button v-for="(image, index) in justified ? [] : images" :key="image.id || image.public_image_path" type="button"
      class="block w-full overflow-hidden text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-[var(--color-brand)]"
      :aria-label="`View image ${index + 1} of ${images.length}`" @click="openImage(index)">
      <slot name="image" :image="image">
        <img class="max-h-[34rem] w-full bg-[var(--color-canvas)] object-contain" :src="image.public_image_path"
          :alt="image.alt || 'Image attached to post'" loading="lazy" />
      </slot>
    </button>
    <LightGallery v-model:open="isOpen" v-model:index="activeIndex" :slides="slides" :plugins="[Thumbnail]"
      :thumbnail="{ toggleThumb: false }" :download="false" />
  </div>
</template>
