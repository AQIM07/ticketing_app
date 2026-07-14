<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\Kategori;
use App\Http\Requests\EventFormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with(['kategori', 'tikets']);

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'asc');
        $query->orderBy('tanggal_waktu', $sort);

        $events = $query->paginate(10);
        $kategoris = \App\Models\Kategori::all();

        return view('pages.admin.events.index', compact('events', 'kategoris'));
    }

    public function create()
    {
        $kategoris = Kategori::all();
        return view('pages.admin.events.create', compact('kategoris'));
    }

    public function store(EventFormRequest $request)
    {
        $data = $request->validated();
        if ($request->filled('cropped_image')) {
            $imageParts = explode(";base64,", $request->cropped_image);
            $imageBase64 = base64_decode($imageParts[1]);
            $imageName = 'events/' . uniqid() . '.jpg';
            Storage::disk('public')->put($imageName, $imageBase64);
            $data['gambar'] = $imageName;
        } elseif ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        }

        $data['user_id'] = Auth::id();

        $event = Event::create($data);

        if ($request->has('tikets')) {
            foreach ($request->tikets as $tiket) {
                $event->tikets()->create($tiket);
            }
        }

        return redirect()->route('events.index')->with('success', 'Event berhasil ditambahkan.');
    }

    public function edit(Event $event)
    {
        $kategoris = Kategori::all();
        $event->load(['tikets', 'statusHistories.user']);
        $hasSales = $event->hasSales();

        return view('pages.admin.events.edit', compact('event', 'kategoris', 'hasSales'));
    }

    public function update(EventFormRequest $request, Event $event)
    {
        $data = $request->validated();

        if ($event->hasSales()) {
            if ($event->tanggal_waktu != $data['tanggal_waktu']) {
                return back()->withErrors(['tanggal_waktu' => 'Tidak dapat mengubah tanggal karena event sudah memiliki penjualan.']);
            }
        }

        if ($request->filled('cropped_image')) {
            if ($event->gambar && Storage::disk('public')->exists($event->gambar)) {
                Storage::disk('public')->delete($event->gambar);
            }
            $imageParts = explode(";base64,", $request->cropped_image);
            $imageBase64 = base64_decode($imageParts[1]);
            $imageName = 'events/' . uniqid() . '.jpg';
            Storage::disk('public')->put($imageName, $imageBase64);
            $data['gambar'] = $imageName;
        } elseif ($request->hasFile('gambar')) {
            if ($event->gambar && Storage::disk('public')->exists($event->gambar)) {
                Storage::disk('public')->delete($event->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        }

        $event->update($data);

        $requestedTicketIds = collect($request->tikets)->pluck('id')->filter()->all();
        
        if (!$event->hasSales()) {
            $event->tikets()->whereNotIn('id', $requestedTicketIds)->delete();
        }

        if ($request->has('tikets')) {
            foreach ($request->tikets as $tiketData) {
                if (isset($tiketData['id'])) {
                    $tiket = $event->tikets()->find($tiketData['id']);
                    if ($tiket) {
                        $tiket->update($tiketData);
                    }
                } else {
                    $event->tikets()->create($tiketData);
                }
            }
        }

        return redirect()->route('events.index')->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        if ($event->hasSales()) {
            return back()->with('error', 'Tidak dapat menghapus event karena sudah memiliki penjualan.');
        }

        if ($event->gambar && Storage::disk('public')->exists($event->gambar)) {
            Storage::disk('public')->delete($event->gambar);
        }

        $event->delete();

        return redirect()->route('events.index')->with('success', 'Event berhasil dihapus.');
    }

    public function show(Event $event)
    {
        $event->load(['kategori', 'tikets']);

        $relatedEvents = Event::with('kategori')
            ->where('kategori_id', $event->kategori_id)
            ->where('id', '!=', $event->id)
            ->where('tanggal_waktu', '>', now())
            ->take(4)
            ->get();

        return view('events.show', [
            'event' => $event,
            'relatedEvents' => $relatedEvents,
        ]);
    }

    public function export()
    {
        $events = Event::with('kategori')->get();
        
        $filename = "events_" . date('Ymd_His') . ".csv";
        
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];
        
        $callback = function() use($events) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Judul', 'Kategori', 'Lokasi', 'Tanggal Waktu', 'Status']);
            
            foreach ($events as $event) {
                fputcsv($file, [
                    $event->id,
                    $event->judul,
                    $event->kategori->nama ?? '-',
                    $event->lokasi,
                    $event->tanggal_waktu->format('Y-m-d H:i'),
                    $event->status
                ]);
            }
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }

    public function bulkDelete(\Illuminate\Http\Request $request)
    {
        $ids = json_decode($request->input('ids', '[]'), true);
        if (!is_array($ids) || empty($ids)) {
            return back()->with('error', 'Tidak ada event yang dipilih.');
        }

        $events = Event::whereIn('id', $ids)->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($events as $event) {
            if ($event->hasSales()) {
                $skipped++;
            } else {
                if ($event->gambar && Storage::disk('public')->exists($event->gambar)) {
                    Storage::disk('public')->delete($event->gambar);
                }
                $event->delete();
                $deleted++;
            }
        }

        $message = "Berhasil menghapus $deleted event.";
        if ($skipped > 0) {
            $message .= " ($skipped event dilewati karena sudah memiliki penjualan)";
            return back()->with('warning', $message);
        }

        return back()->with('success', $message);
    }

    public function clone(Event $event)
    {
        $event->load('tikets');
        
        $newEvent = $event->replicate();
        $newEvent->judul = $event->judul . ' - Copy';
        $newEvent->save();
        
        foreach ($event->tikets as $tiket) {
            $newTiket = $tiket->replicate();
            $newTiket->event_id = $newEvent->id;
            $newTiket->save();
        }
        
        return redirect()->route('events.edit', $newEvent->id)->with('success', 'Event berhasil diduplikasi.');
    }
}
