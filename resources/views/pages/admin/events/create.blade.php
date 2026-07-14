@extends('layouts.admin_layout')

@section('title', 'Tambah Event')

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

    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <h2 class="card-title text-2xl mb-6">Tambah Event Baru</h2>
            <form action="{{ route('events.store') }}" method="POST" enctype="multipart/form-data" id="eventForm">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Judul Event</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="text" name="judul" class="input input-bordered w-full" value="{{ old('judul') }}" required>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Kategori</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="kategori_id" class="select select-bordered w-full" required>
                            <option value="" disabled selected>Pilih Kategori</option>
                            @foreach($kategoris as $kategori)
                                <option value="{{ $kategori->id }}" {{ old('kategori_id') == $kategori->id ? 'selected' : '' }}>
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
                        <input type="text" name="lokasi" class="input input-bordered w-full" value="{{ old('lokasi') }}" required>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Tanggal & Waktu</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="datetime-local" name="tanggal_waktu" class="input input-bordered w-full" value="{{ old('tanggal_waktu') }}" required>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Status Publikasi</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="status_publikasi" class="select select-bordered w-full" required>
                            <option value="Published" {{ old('status_publikasi') == 'Published' ? 'selected' : '' }}>Published</option>
                            <option value="Draft" {{ old('status_publikasi') == 'Draft' ? 'selected' : '' }}>Draft</option>
                            <option value="Cancelled" {{ old('status_publikasi') == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Gambar (Max 2MB)</span>
                        </label>
                        <input type="hidden" name="cropped_image" id="cropped_image">
                        <input type="file" name="gambar" id="gambar" class="file-input file-input-bordered w-full" accept="image/jpeg,image/png,image/jpg" onchange="previewImage(this)">
                    </div>

                    <div class="space-y-2 flex items-center">
                        <div id="imagePreviewContainer" class="hidden">
                            <span class="text-sm font-medium block mb-2">Preview Gambar:</span>
                            <img id="imagePreview" src="" alt="Preview" class="max-w-xs rounded shadow-md max-h-48 object-cover">
                        </div>
                    </div>

                    <div class="space-y-2 md:col-span-2">
                        <label class="block">
                            <span class="text-sm font-medium">Deskripsi</span>
                            <span class="text-error">*</span>
                        </label>
                        <textarea name="deskripsi" class="textarea textarea-bordered w-full h-32" required>{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <!-- Tickets Section -->
                <div class="divider my-8">Informasi Tiket</div>
                
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold">Daftar Tiket</h3>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addTicket()">Tambah Tiket</button>
                </div>

                <div id="ticketsContainer" class="space-y-4">
                    <!-- Ticket cards will be appended here -->
                </div>

                <div class="mt-8 flex justify-end gap-2">
                    <a href="{{ route('events.index') }}" class="btn btn-ghost">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Event</button>
                </div>
            </form>
        </div>
    </div>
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
                
                // Slight delay to ensure modal is visible before initializing cropper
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

    function addTicket() {
        const container = document.getElementById('ticketsContainer');
        const index = ticketIndex++;
        
        const card = document.createElement('div');
        card.className = 'card bg-base-200 shadow-sm border border-base-300 ticket-card';
        card.id = `ticket_${index}`;
        
        card.innerHTML = `
            <div class="card-body p-4">
                <div class="flex justify-between items-center mb-4">
                    <h4 class="font-bold">Tiket #${index + 1}</h4>
                    <button type="button" class="btn btn-error btn-xs text-white" onclick="removeTicket(${index})">Hapus</button>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Tipe Tiket</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="tikets[${index}][tipe]" class="select select-bordered w-full" required>
                            <option value="reguler">Reguler</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Harga</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][harga]" class="input input-bordered w-full" min="0" required>
                    </div>
                    
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Stok</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][stok]" class="input input-bordered w-full" min="0" required>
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
        // Add 1 default ticket
        addTicket();
    });
</script>
@endsection
