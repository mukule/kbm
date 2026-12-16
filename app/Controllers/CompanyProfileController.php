<?php

namespace App\Controllers;

use App\Models\CompanyProfileModel;

/**
 * Settings → Company Profile: the business name, logo and contacts used across the app
 * and on quotations, invoices and reports. Needs settings.manage (see Routes).
 */
class CompanyProfileController extends BaseController
{
    private const MAX_W = 1200;
    private const MAX_H = 600;

    public function index()
    {
        $model = new CompanyProfileModel();
        $row   = $model->orderBy('id')->first();

        if ($this->request->getMethod() === 'POST') {
            return $this->save($model, $row);
        }

        return view('pages/company_profile', [
            'title'   => 'Company Profile',
            'row'     => $row ?? [],
            'company' => company(),
        ]);
    }

    private function save(CompanyProfileModel $model, ?array $row)
    {
        $rules = [
            'name'       => ['label' => 'Business name', 'rules' => 'required|max_length[120]'],
            'short_name' => ['label' => 'Short name', 'rules' => 'required|max_length[20]'],
            'address'    => ['label' => 'Address', 'rules' => 'permit_empty|max_length[255]'],
            'phone'      => ['label' => 'Phone', 'rules' => 'permit_empty|max_length[40]|regex_match[/^[0-9+() \-]+$/]'],
            'email'      => ['label' => 'Email', 'rules' => 'permit_empty|valid_email|max_length[120]'],
            'website'    => ['label' => 'Website', 'rules' => 'permit_empty|max_length[120]|regex_match[/^(https?:\/\/)?[a-z0-9.-]+\.[a-z]{2,}(\/\S*)?$/i]'],
        ];
        $file = $this->request->getFile('logo');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['logo'] = [
                'label'  => 'Logo',
                'rules'  => 'uploaded[logo]|is_image[logo]|mime_in[logo,image/png,image/jpeg,image/webp]|max_size[logo,2048]|max_dims[logo,5000,5000]',
                'errors' => ['mime_in' => 'The logo must be a PNG, JPG or WebP image.', 'max_size' => 'The logo must be 2 MB or smaller.'],
            ];
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $clean = fn (string $key): string => trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($key)));
        $data = [
            'name'       => $clean('name'),
            'short_name' => $clean('short_name'),
            'address'    => $clean('address'),
            'phone'      => $clean('phone'),
            'email'      => strtolower($clean('email')),
            'website'    => $clean('website'),
            'updated_by' => (int) session()->get('user_id') ?: null,
        ];

        $oldLogo = (string) ($row['logo'] ?? '');
        $newLogo = null;

        if (isset($rules['logo'])) {
            $newLogo = $this->storeLogo($file->getTempName());
            if ($newLogo === null) {
                return redirect()->back()->withInput()->with('errors', ['logo' => 'That image could not be read. Try a PNG or JPG file.']);
            }
            $data['logo'] = $newLogo;
        } elseif ($this->request->getPost('remove_logo') === '1') {
            $data['logo'] = null;
        }

        $row ? $model->update($row['id'], $data) : $model->insert($data);

        // The old uploaded file is no longer used.
        if (array_key_exists('logo', $data) && $oldLogo !== '' && $oldLogo !== $newLogo) {
            $this->deleteLogo($oldLogo);
        }

        company(true);

        return redirect()->to('/company-profile')->with('success', 'Company profile saved. It is used across the app and on new documents.');
    }

    /**
     * Re-draws the upload as a fresh PNG (drops anything hidden in the file), scaled down
     * to fit MAX_W × MAX_H, with transparency kept. Returns the stored file name.
     */
    private function storeLogo(string $tmp): ?string
    {
        $src = @imagecreatefromstring((string) file_get_contents($tmp));
        if ($src === false) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_W / $w, self::MAX_H / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = FCPATH . config('Company')->uploadDir;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true)) {
            return null;
        }

        $name = 'logo-' . bin2hex(random_bytes(8)) . '.png';
        $ok = imagepng($dst, $dir . DIRECTORY_SEPARATOR . $name, 9);
        imagedestroy($src);
        imagedestroy($dst);

        return $ok ? $name : null;
    }

    private function deleteLogo(string $file): void
    {
        if (! preg_match('/^logo-[a-f0-9]{16}\.png$/', $file)) {
            return; // only ever delete our own uploads
        }
        $path = FCPATH . config('Company')->uploadDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
