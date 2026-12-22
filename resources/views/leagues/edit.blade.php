@extends('layouts.app')

@section('title', 'Edit League')

@section('content')
<div class="container mx-auto p-6">
    <h1 class="text-3xl font-bold mb-6 text-center text-gray-800">Edit League</h1>

    @if ($errors->any())
        <div class="max-w-lg mx-auto mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-lg mx-auto bg-white p-6 rounded-lg shadow">
        <form action="{{ route('leagues.update', $league->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2" for="name">League Name</label>
                <input
                    class="w-full border border-gray-300 p-2 rounded"
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $league->name) }}"
                    required
                >
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2" for="usta_link">USTA Link</label>
                <input
                    class="w-full border border-gray-300 p-2 rounded"
                    type="url"
                    name="usta_link"
                    id="usta_link"
                    value="{{ old('usta_link', $league->usta_link) }}"
                >
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2" for="tennis_record_link">Tennis Record Link</label>
                <input
                    class="w-full border border-gray-300 p-2 rounded"
                    type="url"
                    name="tennis_record_link"
                    id="tennis_record_link"
                    value="{{ old('tennis_record_link', $league->tennis_record_link) }}"
                >
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2" for="update_source">Update Source</label>
                <select class="w-full border border-gray-300 p-2 rounded" name="update_source" id="update_source">
                    <option value="tennis_record" {{ old('update_source', $league->update_source) === 'tennis_record' ? 'selected' : '' }}>Tennis Record</option>
                    <option value="usta" {{ old('update_source', $league->update_source) === 'usta' ? 'selected' : '' }}>USTA (TennisLink)</option>
                </select>
                <p class="text-sm text-gray-600 mt-1">Where league updates read rosters and schedules from. Tennis Record uses the Tennis Record links; USTA uses the USTA Link above, which must be a TennisLink flight link. Match details still come from Tennis Record.</p>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 font-semibold mb-2" for="NTRP_rating">NTRP Rating</label>
                <input
                    class="w-full border border-gray-300 p-2 rounded"
                    type="number"
                    step="0.5"
                    min="1.0"
                    max="7.0"
                    name="NTRP_rating"
                    id="NTRP_rating"
                    value="{{ old('NTRP_rating', $league->NTRP_rating) }}"
                    placeholder="e.g., 3.5"
                >
            </div>

            <div class="mb-4">
                <label class="flex items-center">
                    <input
                        type="checkbox"
                        name="is_combo"
                        id="is_combo"
                        value="1"
                        {{ old('is_combo', $league->is_combo) ? 'checked' : '' }}
                        class="mr-2"
                    >
                    <span class="text-gray-700 font-semibold">Combo League</span>
                </label>
                <p class="text-sm text-gray-600 mt-1">Check if this is a combo league (hides promoted/playing up filters and dynamic rating colors)</p>
            </div>

            <div class="mb-6">
                <label class="flex items-center">
                    <input
                        type="checkbox"
                        name="active"
                        id="active"
                        value="1"
                        {{ old('active', $league->active) ? 'checked' : '' }}
                        class="mr-2"
                    >
                    <span class="text-gray-700 font-semibold">Active</span>
                </label>
                <p class="text-sm text-gray-600 mt-1">Uncheck to hide this league from the leagues index</p>
            </div>

            <div class="flex justify-between">
                <a href="{{ route('leagues.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded">Back to list</a>
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Update league</button>
            </div>
        </form>
    </div>
</div>
@endsection
