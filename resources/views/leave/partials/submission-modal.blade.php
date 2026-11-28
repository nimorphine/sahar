{{-- Submission Modal Partial --}}
{{-- Usage: @include('leave.partials.submission-modal') --}}

<div x-data="{
        open: false,
        isEdit: false,
        editId: null,
        type: 'remote',
        startDate: '',
        endDate: '',
        startTime: '',
        endTime: '',
        note: '',
        showTimePicker: false,
        selectedUserId: '{{ auth()->id() }}',
        init() {
            this.$watch('type', value => {
                this.showTimePicker = value === 'hourly_leave';
            });
        },
        openCreate() {
            this.isEdit = false;
            this.editId = null;
            this.type = 'remote';
            this.startDate = '';
            this.endDate = '';
            this.startTime = '';
            this.endTime = '';
            this.note = '';
            this.showTimePicker = false;
            this.selectedUserId = '{{ auth()->id() }}';
            this.open = true;
        },
        openWithDate(jalaliDate) {
            this.isEdit = false;
            this.editId = null;
            this.type = 'remote';
            this.startDate = jalaliDate;
            this.endDate = jalaliDate;
            this.startTime = '';
            this.endTime = '';
            this.note = '';
            this.showTimePicker = false;
            this.selectedUserId = '{{ auth()->id() }}';
            this.open = true;
        },
        openEdit(ev) {
            this.isEdit = true;
            this.editId = ev.id;
            this.type = ev.type || 'remote';
            this.startDate = ev.jalaliStart || '';
            this.endDate = ev.jalaliEnd || ev.jalaliStart || '';
            this.startTime = ev.startTime || '';
            this.endTime = ev.endTime || '';
            this.note = ev.note || '';
            this.showTimePicker = this.type === 'hourly_leave';
            this.selectedUserId = String(ev.userId);
            this.open = true;
        }
    }"
     x-on:open-leave-modal.window="openCreate()"
     x-on:open-leave-modal-with-date.window="openWithDate($event.detail.date)"
     x-on:open-edit-leave-modal.window="openEdit($event.detail); selectedUserId = String($event.detail.userId)"
     id="leave-modal-wrapper">

    {{-- Trigger Button --}}
    <button @click="openCreate()"
            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition-all duration-150 text-sm">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
        </svg>
        ثبت وضعیت جدید
    </button>
    @if(auth()->user()->role === 'manager')
        <a href="{{ route('leave.export') }}"
        class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 active:bg-green-800 text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition-all duration-150 text-sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>خروجی اکسل</span>
        </a>
    @endif

    {{-- Backdrop --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="open = false"
         class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40"
         style="display: none;"></div>

    {{-- Modal --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="display: none;">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg" @click.stop dir="rtl">

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="text-lg font-bold text-gray-900" x-text="isEdit ? 'ویرایش وضعیت' : 'ثبت وضعیت جدید'">ثبت وضعیت جدید</h2>
                <button @click="open = false"
                        class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Form --}}
            <form method="POST" :action="isEdit ? `/leave-requests/${editId}` : '{{ route('leave.store') }}'" class="p-6 space-y-5">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                @if(auth()->user()->role === 'manager')
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">ثبت برای سرباز</label>
                    <select name="user_id"
                            x-model="selectedUserId"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none bg-no-repeat bg-[left_0.75rem_center] pl-9 pr-3">
                        @foreach($users ?? [] as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                {{-- Request Type --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">نوع درخواست</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach([
                            'remote' => ['label' => 'دورکاری', 'icon' => '🏠', 'color' => 'blue'],
                            'daily_leave' => ['label' => 'مرخصی روزانه', 'icon' => '🏖', 'color' => 'amber'],
                            'hourly_leave' => ['label' => 'مرخصی ساعتی', 'icon' => '⏱', 'color' => 'purple'],
                            'sick_leave' => ['label' => 'استعلاجی', 'icon' => '🏥', 'color' => 'red'],
                        ] as $value => $item)
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="{{ $value }}" x-model="type" class="sr-only">
                            <div :class="{
                                    'ring-2 ring-blue-500 bg-blue-50': type === '{{ $value }}',
                                    'hover:bg-gray-50': type !== '{{ $value }}'
                                 }"
                                 class="flex items-center gap-2 px-3 py-2.5 rounded-xl border border-gray-200 transition-all text-sm font-medium text-gray-700">
                                <span class="text-base">{{ $item['icon'] }}</span>
                                <span>{{ $item['label'] }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                    @error('type')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Auto-approve notice for remote --}}
                <div x-show="type === 'remote'"
                     class="flex items-center gap-2 bg-blue-50 text-blue-700 text-xs rounded-lg px-3 py-2"
                     style="display: none;">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    درخواست دورکاری به‌طور خودکار تایید می‌شود.
                </div>

                {{-- Dates --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">تاریخ شروع</label>
                        <input type="text"
                               name="jalali_start_date"
                               x-model="startDate"
                               id="modal_start_date"
                               dir="ltr"
                               placeholder="۱۴۰۳/۰۱/۰۱"
                               autocomplete="off"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-right"
                               readonly>
                        @error('jalali_start_date')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">تاریخ پایان</label>
                        <input type="text"
                               name="jalali_end_date"
                               x-model="endDate"
                               id="modal_end_date"
                               dir="ltr"
                               placeholder="۱۴۰۳/۰۱/۰۱"
                               autocomplete="off"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-right"
                               readonly>
                        @error('jalali_end_date')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Time Pickers (only for hourly_leave) --}}
                <div x-show="showTimePicker"
                     x-transition
                     class="grid grid-cols-2 gap-3"
                     style="display: none;">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">ساعت شروع</label>
                        <input type="time"
                               name="start_time"
                               x-model="startTime"
                               dir="ltr"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        @error('start_time')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">ساعت پایان</label>
                        <input type="time"
                               name="end_time"
                               x-model="endTime"
                               dir="ltr"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        @error('end_time')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Note --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                        توضیحات
                        <span class="text-gray-400 font-normal">(اختیاری)</span>
                    </label>
                    <textarea name="note"
                              x-model="note"
                              rows="2"
                              placeholder="در صورت نیاز توضیح کوتاهی وارد کنید..."
                              class="w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
                    @error('note')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Actions --}}
                <div class="flex gap-3 pt-1">
                    <button type="submit"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition-colors text-sm shadow-sm"
                            x-text="isEdit ? 'ذخیره تغییرات' : 'ثبت درخواست'">
                        ثبت درخواست
                    </button>
                    <button type="button"
                            @click="open = false"
                            class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-xl transition-colors text-sm">
                        انصراف
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    // Initialize Jalali datepicker after Alpine.js is ready
    document.addEventListener('alpine:init', () => {
        // Datepicker will be initialized after DOM ready
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof jalaliDatepicker !== 'undefined') {
            jalaliDatepicker.startWatch({
                minDate: false,
                maxDate: false,
                separateByComma: false,
                showExtraDay: true,
                ganali: true,
            });
        }
    });
</script>
@endpush
@endonce
