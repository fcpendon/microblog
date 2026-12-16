<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string|max:150',
            'images' => 'sometimes|array|max:10',
            'images.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5000',
            'removed_image_ids' => 'sometimes|array',
            'removed_image_ids.*' => 'required|integer|distinct',
        ];
    }

    /**
     * Ensure retained images and uploads do not exceed the post limit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $post = $this->route('post');

            if (! $post instanceof Post || $validator->errors()->isNotEmpty()) {
                return;
            }

            $retainedCount = $post->images()
                ->whereNotIn('id', $this->input('removed_image_ids', []))
                ->count();

            if ($retainedCount + count($this->file('images', [])) > 10) {
                $validator->errors()->add('images', 'A post can have at most 10 images.');
            }
        }];
    }
}
