@extends('layouts.admin_layout')

@section('title', 'Edit Event')

@section('content')
<div class="container mx-auto p-10">
    <div class="mb-6">
        <a href="{{ route('events.index') }}" class="btn btn-outline">Kembali</a>
    </div>

    @if ($errors->any())
    <div class="alert alert-error mb-4">
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($hasSales)
    <div class="alert alert-warning mb-4 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span>Peringatan: Event ini sudah memiliki penjualan tiket. Beberapa field mungkin tidak dapat diubah.</span>
    </div>
    @endif

    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h2 class="card-title text-2xl mb-6">Edit Event</h2>
            <form action="{{ route('events.update', $event->id) }}" method="POST" enctype="multipart/form-data" id="eventForm">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Judul Event</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="text" name="judul" class="input input-bordered w-full" value="{{ old('judul', $event->judul) }}" required>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Kategori</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="kategori_id" class="select select-bordered w-full" required>
                            <option value="" disabled>Pilih Kategori</option>
                            @foreach($kategoris as $kategori)
                            <option value="{{ $kategori->id }}" {{ old('kategori_id', $event->kategori_id) == $kategori->id ? 'selected' : '' }}>
                                {{ $kategori->nama }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Lokasi</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="text" name="lokasi" class="input input-bordered w-full" value="{{ old('lokasi', $event->lokasi) }}" required>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Tanggal & Waktu</span>
                            <span class="text-error">*</span>
                            @if($hasSales) <span class="text-warning text-xs ml-1">(Terkunci karena sudah terjual)</span> @endif
                        </label>
                        <input type="datetime-local" name="tanggal_waktu" class="input input-bordered w-full" value="{{ old('tanggal_waktu', $event->tanggal_waktu->format('Y-m-d\TH:i')) }}" required {{ $hasSales ? 'readonly' : '' }}>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Status Publikasi</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="status_publikasi" class="select select-bordered w-full" required>
                            <option value="Published" {{ old('status_publikasi', $event->status_publikasi) == 'Published' ? 'selected' : '' }}>Published</option>
                            <option value="Draft" {{ old('status_publikasi', $event->status_publikasi) == 'Draft' ? 'selected' : '' }}>Draft</option>
                            <option value="Cancelled" {{ old('status_publikasi', $event->status_publikasi) == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Gambar (Max 2MB)</span>
                        </label>
                        <input type="hidden" name="cropped_image" id="cropped_image">
                        <input type="file" name="gambar" id="gambar" class="file-input file-input-bordered w-full" accept="image/jpeg,image/png,image/jpg" onchange="previewImage(this)">
                        <span class="text-xs text-gray-500 block mt-1">Kosongkan jika tidak ingin mengubah gambar</span>
                    </div>

                    <div class="space-y-2 flex items-center gap-4">
                        <div>
                            <span class="text-sm font-medium block mb-2">Gambar Saat Ini:</span>
                            <img src="{{ $event->image_url }}" alt="Current Image" class="max-w-[120px] rounded shadow-md object-cover">
                        </div>
                        <div id="imagePreviewContainer" class="hidden">
                            <span class="text-sm font-medium block mb-2 text-primary">Gambar Baru:</span>
                            <img id="imagePreview" src="" alt="Preview" class="max-w-[120px] rounded shadow-md object-cover border-2 border-primary">
                        </div>
                    </div>

                    <div class="space-y-2 md:col-span-2">
                        <label class="block">
                            <span class="text-sm font-medium">Deskripsi</span>
                            <span class="text-error">*</span>
                        </label>
                        <textarea name="deskripsi" class="textarea textarea-bordered w-full h-32" required>{{ old('deskripsi', $event->deskripsi) }}</textarea>
                    </div>
                </div>

                <!-- Tickets Section -->
                <div class="divider my-8">Informasi Tiket</div>

                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold">Daftar Tiket</h3>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addTicket()">Tambah Tiket Baru</button>
                </div>

                <div id="ticketsContainer" class="space-y-4">
                </div>

                <div class="mt-8 flex justify-end gap-2">
                    <a href="{{ route('events.index') }}" class="btn btn-ghost">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Status History Card -->
    <div class="card bg-base-100 shadow-xl mt-8">
        <div class="card-body">
            <h2 class="card-title text-2xl font-bold mb-4">Riwayat Status Publikasi</h2>
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Oleh</th>
                            <th>Status Lama</th>
                            <th>Status Baru</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($event->statusHistories->sortByDesc('created_at') as $history)
                        <tr>
                            <td>{{ $history->created_at->format('d M Y, H:i:s') }}</td>
                            <td>{{ $history->user->name ?? 'Sistem' }}</td>
                            <td>
                                @if($history->old_status)
                                    <span class="badge badge-ghost">{{ $history->old_status }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-primary">{{ $history->new_status }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4">Belum ada riwayat perubahan status.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="event-data"
        data-has-sales="{{ $hasSales ? 'true' : 'false' }}"
        data-tickets="{{ json_encode($event->tikets) }}"
        style="display: none;"></div>
</div>

<!-- Cropper Modal -->
<dialog id="cropperModal" class="modal">
  <div class="modal-box w-11/12 max-w-3xl">
    <h3 class="font-bold text-lg mb-4">Potong Gambar</h3>
    <div class="flex justify-center bg-gray-200 rounded" style="max-height: 400px; overflow: hidden;">
        <img id="cropperImage" src="" style="max-width: 100%; display: block;">
    </div>
    <div class="modal-action">
      <button type="button" class="btn" onclick="document.getElementById('cropperModal').close()">Batal</button>
      <button type="button" class="btn btn-primary" onclick="cropImage()">Crop & Simpan</button>
    </div>
  </div>
</dialog>

<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
    var ticketIndex = 0;
    var eventDataElement = document.getElementById('event-data');
    var hasSales = eventDataElement.getAttribute('data-has-sales') === 'true';
    var existingTickets = JSON.parse(eventDataElement.getAttribute('data-tickets'));
    var cropper = null;

    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('cropperImage').src = e.target.result;
                document.getElementById('cropperModal').showModal();
                
                if (cropper) {
                    cropper.destroy();
                }
                
                setTimeout(() => {
                    cropper = new Cropper(document.getElementById('cropperImage'), {
                        aspectRatio: 16 / 9,
                        viewMode: 2,
                    });
                }, 100);
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function cropImage() {
        if (!cropper) return;
        const canvas = cropper.getCroppedCanvas({
            width: 800,
            height: 450,
        });
        const base64 = canvas.toDataURL('image/jpeg', 0.8);
        document.getElementById('cropped_image').value = base64;
        
        document.getElementById('imagePreview').src = base64;
        document.getElementById('imagePreviewContainer').classList.remove('hidden');
        
        document.getElementById('cropperModal').close();
    }

    function addTicket(ticketData = null) {
        const container = document.getElementById('ticketsContainer');
        const index = ticketIndex++;
        const isExisting = ticketData !== null;

        const card = document.createElement('div');
        card.className = 'card bg-base-200 shadow-sm border border-base-300 ticket-card';
        card.id = `ticket_${index}`;

        // Define values
        const idValue = isExisting ? ticketData.id : '';
        const tipeValue = isExisting ? ticketData.tipe : 'reguler';
        const hargaValue = isExisting ? ticketData.harga : '';
        const stokValue = isExisting ? ticketData.stok : '';

        // Define restrictions
        const canDelete = !isExisting || !hasSales;
        const deleteBtnHtml = canDelete ?
            `<button type="button" class="btn btn-error btn-xs text-white" onclick="removeTicket(${index})">Hapus</button>` :
            `<span class="badge badge-warning text-xs">Sudah Terjual</span>`;

        const hiddenIdHtml = isExisting ? `<input type="hidden" name="tikets[${index}][id]" value="${idValue}">` : '';

        card.innerHTML = `
            <div class="card-body p-4">
                ${hiddenIdHtml}
                <div class="flex justify-between items-center mb-4">
                    <h4 class="font-bold">Tiket #${index + 1}</h4>
                    ${deleteBtnHtml}
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Tipe Tiket</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="tikets[${index}][tipe]" class="select select-bordered w-full" required>
                            <option value="reguler" ${tipeValue === 'reguler' ? 'selected' : ''}>Reguler</option>
                            <option value="premium" ${tipeValue === 'premium' ? 'selected' : ''}>Premium</option>
                        </select>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Harga</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][harga]" class="input input-bordered w-full" min="0" value="${hargaValue}" required>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Stok</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][stok]" class="input input-bordered w-full" min="0" value="${stokValue}" required>
                    </div>
                </div>
            </div>
        `;

        container.appendChild(card);
        updateTicketHeaders();
    }

    function removeTicket(index) {
        const card = document.getElementById(`ticket_${index}`);
        if (card) {
            card.remove();
            updateTicketHeaders();
        }
    }

    function updateTicketHeaders() {
        const cards = document.querySelectorAll('.ticket-card');
        cards.forEach((card, i) => {
            const header = card.querySelector('h4');
            header.innerText = 'Tiket #' + (i + 1);
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (existingTickets && existingTickets.length > 0) {
            existingTickets.forEach(ticket => {
                addTicket(ticket);
            });
        } else {
            addTicket();
        }
    });
</script>
@endsection