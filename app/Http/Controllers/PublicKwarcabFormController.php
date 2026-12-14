<?php

namespace App\Http\Controllers;

use App\Mail\KwarcabSubmissionCopyMail;
use App\Models\KwarcabForm;
use App\Models\KwarcabSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class PublicKwarcabFormController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $form = KwarcabForm::query()->where('slug', $slug)->first();

        if (! $form) {
            return response()->json([
                'message' => 'Formulir tidak ditemukan.',
            ], 404);
        }

        if (! $form->is_active) {
            return response()->json([
                'message' => 'Formulir ini sedang ditutup oleh Admin Renbang.',
            ], 403);
        }

        return response()->json([
            'form' => [
                'id' => $form->id,
                'slug' => $form->slug,
                'tahun' => $form->tahun,
                'judul' => $form->judul,
                'deskripsi' => $form->deskripsi,
                'kategori' => $form->kategori,
                'fields' => $form->fields,
                'send_email_copy' => $form->send_email_copy,
            ],
            'kwarcab_list' => KwarcabForm::KWARCAB_LIST,
        ]);
    }

    public function submit(Request $request, string $slug): JsonResponse
    {
        $form = KwarcabForm::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'kwarcab_nama' => ['required', 'string', Rule::in(KwarcabForm::KWARCAB_LIST)],
            'nama_pengisi' => ['required', 'string', 'max:150'],
            'jabatan_pengisi' => ['nullable', 'string', 'max:150'],
            'email_pengisi' => ['required', 'email', 'max:180'],
            'answers' => ['required', 'array'],
        ]);

        $metrics = [
            'gudep_count' => 0,
            'kegiatan_count' => 0,
            'anggaran_cabang' => 0,
            'realisasi_cabang' => 0,
            'progres_persen' => 0,
        ];

        foreach ($form->fields ?? [] as $field) {
            $fid = $field['id'] ?? '';
            $metricKey = $field['metric_key'] ?? null;
            if (! $metricKey || ! array_key_exists($metricKey, $metrics)) {
                continue;
            }
            $rawVal = $validated['answers'][$fid] ?? 0;
            $numVal = is_numeric($rawVal)
                ? (int) $rawVal
                : (int) preg_replace('/[^\d]/', '', (string) $rawVal);

            $metrics[$metricKey] = $metricKey === 'progres_persen'
                ? max(0, min(100, $numVal))
                : max(0, $numVal);
        }

        // Default at least 1 kegiatan if form is rencana_program/laporan_realisasi and kegiatan_count wasn't mapped
        if (in_array($form->kategori, ['rencana_program', 'laporan_realisasi'], true) && $metrics['kegiatan_count'] === 0) {
            $metrics['kegiatan_count'] = 1;
        }

        $submission = KwarcabSubmission::create([
            'kwarcab_form_id' => $form->id,
            'tahun' => $form->tahun,
            'kwarcab_nama' => $validated['kwarcab_nama'],
            'nama_pengisi' => $validated['nama_pengisi'],
            'jabatan_pengisi' => $validated['jabatan_pengisi'] ?? null,
            'email_pengisi' => strtolower(trim($validated['email_pengisi'])),
            'answers' => $validated['answers'],
            ...$metrics,
            'ip_address' => $request->ip(),
        ]);

        $emailSent = false;
        if ($form->send_email_copy) {
            try {
                Mail::to($submission->email_pengisi)->send(new KwarcabSubmissionCopyMail($form, $submission));
                $submission->update(['email_sent_at' => now()]);
                $emailSent = true;
            } catch (\Throwable) {
                // Keep submission successful even if SMTP isn't configured in dev/local
            }
        }

        return response()->json([
            'message' => $emailSent
                ? "Jawaban untuk {$submission->kwarcab_nama} berhasil dikirim! Salinan jawaban telah dikirim ke {$submission->email_pengisi}."
                : "Jawaban untuk {$submission->kwarcab_nama} berhasil disimpan dan langsung tersinkron ke Layer Kwarcab.",
            'email_sent' => $emailSent,
            'data' => $submission,
        ], 201);
    }
}
