@if(session('success'))
    <div x-data="{ show: true }" x-show="show" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg relative">
        <div class="flex items-center">
            <i class="fa-solid fa-circle-check w-5 h-5 mr-2 text-green-500"></i>
            {{ session('success') }}
        </div>
        <button type="button" @click="show = false" class="absolute top-3 right-3 text-green-700 hover:text-green-900">
            <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
        </button>
    </div>
@endif

@if(session('error'))
    <div x-data="{ show: true }" x-show="show" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative">
        <div class="flex items-center">
            <i class="fa-solid fa-circle-info w-5 h-5 mr-2 text-blue-500"></i>
            {{ session('error') }}
        </div>
        <button type="button" @click="show = false" class="absolute top-3 right-3 text-red-700 hover:text-red-900">
            <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
        </button>
    </div>
@endif