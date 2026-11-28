<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeaveRequestRequest extends FormRequest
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
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:remote,daily_leave,hourly_leave,sick_leave'],
            'jalali_start_date' => ['required', 'string'],
            'jalali_end_date' => ['required', 'string'],
            'start_time' => ['nullable', 'required_if:type,hourly_leave', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_if:type,hourly_leave', 'date_format:H:i', 'after:start_time'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get human-readable attribute names.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'نوع درخواست',
            'jalali_start_date' => 'تاریخ شروع',
            'jalali_end_date' => 'تاریخ پایان',
            'start_time' => 'ساعت شروع',
            'end_time' => 'ساعت پایان',
            'note' => 'توضیحات',
        ];
    }

    /**
     * Get custom messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'نوع درخواست الزامی است.',
            'type.in' => 'نوع درخواست انتخاب شده معتبر نیست.',
            'jalali_start_date.required' => 'تاریخ شروع الزامی است.',
            'jalali_end_date.required' => 'تاریخ پایان الزامی است.',
            'start_time.required_if' => 'ساعت شروع برای مرخصی ساعتی الزامی است.',
            'end_time.required_if' => 'ساعت پایان برای مرخصی ساعتی الزامی است.',
            'end_time.after' => 'ساعت پایان باید بعد از ساعت شروع باشد.',
        ];
    }
}
