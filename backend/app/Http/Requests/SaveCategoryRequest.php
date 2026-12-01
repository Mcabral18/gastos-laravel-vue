<?php

namespace App\Http\Requests;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation used both to create and to rename a category.
 */
class SaveCategoryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The name must be unique among the user's own categories (two users can
     * both have "Lazer"). When renaming, the category itself is ignored.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('categories')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('category')),
            ],
        ];
    }

    /**
     * Extra check when creating: limit how many categories a user can have.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $isCreating = $this->route('category') === null;

                if ($isCreating && $this->user()->categories()->count() >= Category::MAX_PER_USER) {
                    $validator->errors()->add('name', __('You can have at most :max categories.', [
                        'max' => Category::MAX_PER_USER,
                    ]));
                }
            },
        ];
    }
}
