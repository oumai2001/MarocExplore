<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItineraryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'category' => 'required|string|in:plage,montagne,rivière,monument,désert,ville,autre', // <-- تعديل هنا
            'duration' => 'required|integer|min:1',
            'image' => 'nullable|string|url',
            'destinations' => 'required|array|min:2',
            'destinations.*.name' => 'required|string|max:255',
            'destinations.*.accommodation' => 'required|string|max:255',
            'destinations.*.places' => 'nullable|array',
            'destinations.*.places.*.name' => 'required_with:destinations.*.places|string|max:255',
            'destinations.*.places.*.type' => 'required_with:destinations.*.places|string|in:visit,activity,dish',
            'destinations.*.places.*.description' => 'nullable|string'
        ];

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['title'] = 'sometimes|string|max:255';
            $rules['category'] = 'sometimes|string|in:plage,montagne,rivière,monument,désert,ville,autre'; // <-- تعديل هنا
            $rules['duration'] = 'sometimes|integer|min:1';
            $rules['destinations'] = 'sometimes|array|min:2';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est requis',
            'category.required' => 'La catégorie est requise',
            'category.in' => 'Catégorie invalide (plage, montagne, rivière, monument, désert, ville, autre)',
            'duration.required' => 'La durée est requise',
            'duration.integer' => 'La durée doit être un nombre',
            'destinations.required' => 'Au moins deux destinations sont requises',
            'destinations.min' => 'Un itinéraire doit contenir au moins deux destinations',
            'destinations.*.name.required' => 'Le nom de chaque destination est requis',
            'destinations.*.accommodation.required' => 'Le lieu de logement est requis pour chaque destination'
        ];
    }
}