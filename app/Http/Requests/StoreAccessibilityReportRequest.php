<?php

namespace App\Http\Requests;

use App\Enums\ReportCategory;
use App\Services\Reports\ReportPhotoProcessingException;
use App\Services\Reports\ReportPhotoProcessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAccessibilityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('description'))) {
            $description = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $this->input('description'));

            $this->merge([
                'description' => trim($description),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxFiles = max(1, (int) config('reports.photos.max_files', 3));
        $maxKilobytes = max(1, (int) config('reports.photos.max_kb', 5120));
        $minDescription = max(1, (int) config('reports.description.min', 10));
        $maxDescription = max($minDescription, (int) config('reports.description.max', 1500));

        return [
            'website' => ['prohibited'],
            'pedestrian_segment_id' => [
                'nullable',
                'integer',
                Rule::exists('pedestrian_segments', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
                'required_with:longitude',
                'required_without:pedestrian_segment_id',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
                'required_with:latitude',
                'required_without:pedestrian_segment_id',
            ],
            'category' => [
                'required',
                'string',
                Rule::in(ReportCategory::values()),
            ],
            'description' => [
                'required',
                'string',
                "min:{$minDescription}",
                "max:{$maxDescription}",
            ],
            'observed_at' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.now()->toDateString(),
            ],
            'photos' => [
                'nullable',
                'array',
                "max:{$maxFiles}",
            ],
            'photos.*' => [
                'required',
                'file',
                "max:{$maxKilobytes}",
                'mimetypes:image/jpeg,image/png,image/webp',
            ],
            'consent' => [
                'accepted',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minDescription = max(1, (int) config('reports.description.min', 10));
        $maxDescription = max($minDescription, (int) config('reports.description.max', 1500));
        $maxFiles = max(1, (int) config('reports.photos.max_files', 3));
        $maxMegabytes = (int) ceil(max(1, (int) config('reports.photos.max_kb', 5120)) / 1024);

        return [
            'website.prohibited' => 'Laporan tidak dapat diproses. Periksa kembali isian Anda.',
            'pedestrian_segment_id.integer' => 'Segmen yang dipilih tidak valid.',
            'pedestrian_segment_id.exists' => 'Segmen yang dipilih tidak ditemukan atau sudah tidak aktif.',
            'latitude.numeric' => 'Koordinat lintang harus berupa angka.',
            'latitude.between' => 'Koordinat lintang harus berada di antara -90 dan 90.',
            'latitude.required_with' => 'Isi koordinat lintang dan bujur bersama-sama.',
            'latitude.required_without' => 'Pilih lokasi di peta, pilih segmen OSM, atau gunakan lokasi Anda.',
            'longitude.numeric' => 'Koordinat bujur harus berupa angka.',
            'longitude.between' => 'Koordinat bujur harus berada di antara -180 dan 180.',
            'longitude.required_with' => 'Isi koordinat lintang dan bujur bersama-sama.',
            'longitude.required_without' => 'Pilih lokasi di peta, pilih segmen OSM, atau gunakan lokasi Anda.',
            'category.required' => 'Pilih kategori kondisi jalur.',
            'category.in' => 'Kategori kondisi jalur tidak dikenal.',
            'description.required' => 'Tuliskan deskripsi kondisi jalur.',
            'description.string' => 'Deskripsi kondisi jalur harus berupa teks.',
            'description.min' => "Deskripsi minimal {$minDescription} karakter.",
            'description.max' => "Deskripsi maksimal {$maxDescription} karakter.",
            'observed_at.required' => 'Isi tanggal observasi.',
            'observed_at.date_format' => 'Tanggal observasi harus berformat tanggal yang valid.',
            'observed_at.before_or_equal' => 'Tanggal observasi tidak boleh di masa depan.',
            'photos.array' => 'Lampiran foto tidak valid.',
            'photos.max' => "Maksimal {$maxFiles} foto.",
            'photos.*.required' => 'Berkas foto tidak valid.',
            'photos.*.file' => 'Berkas foto tidak valid.',
            'photos.*.uploaded' => "Foto gagal diunggah. Pastikan ukuran tiap foto maksimal {$maxMegabytes} MB.",
            'photos.*.max' => "Ukuran tiap foto maksimal {$maxMegabytes} MB.",
            'photos.*.mimetypes' => 'Format foto harus JPEG, PNG, atau WebP.',
            'consent.accepted' => 'Centang persetujuan sebelum mengirim laporan.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $photos = $this->file('photos', []);

            if (! is_array($photos)) {
                return;
            }

            $processor = app(ReportPhotoProcessor::class);

            foreach ($photos as $index => $photo) {
                if (! $photo instanceof UploadedFile) {
                    $validator->errors()->add("photos.{$index}", 'Berkas foto tidak valid.');

                    continue;
                }

                $realPath = $photo->getRealPath();

                if ($realPath === false) {
                    $validator->errors()->add("photos.{$index}", 'Berkas foto tidak dapat dibaca.');

                    continue;
                }

                try {
                    $processor->inspect($realPath);
                } catch (ReportPhotoProcessingException $exception) {
                    $validator->errors()->add("photos.{$index}", $exception->getMessage());
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pedestrian_segment_id' => 'segmen OSM',
            'latitude' => 'koordinat lintang',
            'longitude' => 'koordinat bujur',
            'category' => 'kategori',
            'description' => 'deskripsi',
            'observed_at' => 'tanggal observasi',
            'photos' => 'foto',
            'photos.*' => 'foto',
            'consent' => 'persetujuan',
        ];
    }
}
