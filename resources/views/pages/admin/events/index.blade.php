@extends('layouts.admin_layout')

@section('title', 'Manajemen Event')

@section('content')
<div class="container mx-auto p-10">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-semibold">Manajemen Event</h1>
        <div class="flex gap-2">
            <button type="button" class="btn btn-error text-white" id="bulkDeleteBtn" style="display: none;" onclick="submitBulkDelete()">Hapus Terpilih</button>
            <a href="{{ route('events.export') }}" class="btn btn-success text-white">Export Excel</a>
            <a href="{{ route('events.create') }}" class="btn btn-primary">Tambah Event</a>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
    <div class="alert alert-success mb-4 shadow-sm">
        <span>{{ session('success') }}</span>
    </div>
    @endif
    
    @if(session('error'))
    <div class="alert alert-error mb-4 shadow-sm">
        <span>{{ session('error') }}</span>
    </div>
    @endif
    
    @if(session('warning'))
    <div class="alert alert-warning mb-4 shadow-sm">
        <span>{{ session('warning') }}</span>
    </div>
    @endif

    <!-- Filter Form -->
    <div class="bg-white p-5 rounded-box shadow-xs mb-6">
        <form action="{{ route('events.index') }}" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
            <div class="form-control w-full md:w-1/3">
                <label class="label"><span class="label-text">Pencarian</span></label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau lokasi..." class="input input-bordered w-full" />
            </div>
            
            <div class="form-control w-full md:w-1/4">
                <label class="label"><span class="label-text">Kategori</span></label>
                <select name="kategori_id" class="select select-bordered w-full">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" {{ request('kategori_id') == $kategori->id ? 'selected' : '' }}>
                            {{ $kategori->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="form-control w-full md:w-1/4">
                <label class="label"><span class="label-text">Urutkan Tanggal</span></label>
                <select name="sort" class="select select-bordered w-full">
                    <option value="asc" {{ request('sort', 'asc') == 'asc' ? 'selected' : '' }}>Terlama ke Terbaru</option>
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terbaru ke Terlama</option>
                </select>
            </div>
            
            <div class="flex gap-2 w-full md:w-auto">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('events.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded-box bg-white p-5 shadow-xs">
        <table class="table w-full">
            <thead>
                <tr>
                    <th>
                        <label>
                            <input type="checkbox" class="checkbox" id="selectAllBtn" onclick="toggleSelectAll()" />
                        </label>
                    </th>
                    <th>Gambar</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Tanggal</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                <tr>
                    <th>
                        <label>
                            <input type="checkbox" class="checkbox row-checkbox" value="{{ $event->id }}" onclick="updateBulkDeleteBtn()" />
                        </label>
                    </th>
                    <td>
                        <div class="avatar">
                            <div class="w-16 h-16 rounded">
                                <img src="{{ $event->image_url }}" alt="{{ $event->judul }}" class="object-cover" />
                            </div>
                        </div>
                    </td>
                    <td class="font-bold">{{ $event->judul }}</td>
                    <td>{{ $event->kategori->nama ?? '-' }}</td>
                    <td>{{ $event->tanggal_waktu->format('d M Y, H:i') }}</td>
                    <td>{{ $event->lokasi }}</td>
                    <td>
                        @php
                            $status = $event->status;
                            $badgeClass = 'badge-ghost';
                            if($status == 'Upcoming') $badgeClass = 'badge-primary';
                            elseif($status == 'Ongoing') $badgeClass = 'badge-success';
                            elseif($status == 'Completed') $badgeClass = 'badge-neutral';
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <a href="{{ route('events.show', $event->id) }}" class="btn btn-sm btn-info text-white" target="_blank">View</a>
                            <a href="{{ route('events.edit', $event->id) }}" class="btn btn-sm btn-warning text-white">Edit</a>
                            <form action="{{ route('events.clone', $event->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menggandakan event ini?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-secondary text-white">Clone</button>
                            </form>
                            <form action="{{ route('events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus event ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-error text-white">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4">Tidak ada event ditemukan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        
        <!-- Pagination -->
        <div class="mt-4">
            {{ $events->appends(request()->except('page'))->links() }}
        </div>
    </div>
</div>

<script>
    function toggleSelectAll() {
        const checkboxes = document.querySelectorAll('.row-checkbox');
        const selectAllBtn = document.getElementById('selectAllBtn');
        checkboxes.forEach(cb => cb.checked = selectAllBtn.checked);
        updateBulkDeleteBtn();
    }

    function updateBulkDeleteBtn() {
        const checked = document.querySelectorAll('.row-checkbox:checked').length;
        const btn = document.getElementById('bulkDeleteBtn');
        if (checked > 0) {
            btn.style.display = 'inline-block';
        } else {
            btn.style.display = 'none';
        }
    }

    function submitBulkDelete() {
        if (!confirm('Apakah Anda yakin ingin menghapus event yang dipilih? Event dengan penjualan tiket akan diabaikan.')) return;
        const checked = document.querySelectorAll('.row-checkbox:checked');
        const ids = Array.from(checked).map(cb => cb.value);
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = "{{ route('events.bulk_delete') }}";
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = "{{ csrf_token() }}";
        form.appendChild(csrfToken);
        
        const methodToken = document.createElement('input');
        methodToken.type = 'hidden';
        methodToken.name = '_method';
        methodToken.value = 'DELETE';
        form.appendChild(methodToken);
        
        const idsInput = document.createElement('input');
        idsInput.type = 'hidden';
        idsInput.name = 'ids';
        idsInput.value = JSON.stringify(ids);
        form.appendChild(idsInput);
        
        document.body.appendChild(form);
        form.submit();
    }
</script>
@endsection
