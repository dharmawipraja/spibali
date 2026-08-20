<?php
/**
 * HTML notification body for /pendaftaran/ (matches Ninja Forms on spibali.id).
 */

declare(strict_types=1);

const PENDAFTARAN_TITLE = <<<'HTML'
<font size="-1"><p class="MsoNormal" align="center" style="text-align:center;page-break-after:avoid;text-autospace:ideograph-numeric ideograph-other;word-break:normal"><b><span style="font-size:14.0pt;font-family:&quot;Tahoma&quot;,sans-serif">FORMULIR&nbsp;</span></b><b><span style="font-size:14.0pt;font-family:&quot;Tahoma&quot;,sans-serif">PENDAFTARAN<br></span></b><b><span style="font-size:14pt"><font face="Tahoma, sans-serif">SEKOLAH PERHOTELAN INTERNASIONAL (SPI)<br></font></span></b><b><span style="font-size:14.0pt;font-family:&quot;Harlow Solid Italic&quot;">International&nbsp;</span></b><b><span style="font-size:14.0pt;font-family:&quot;Harlow Solid Italic&quot;">Hotel&nbsp;</span></b><b><span style="font-size:14.0pt;font-family:&quot;Harlow Solid Italic&quot;">School</span></b></p>
<p class="MsoNormal" align="center" style="text-align:center;page-break-after:avoid;text-autospace:ideograph-numeric ideograph-other;word-break:normal">
</p><p>
</p>
<p></p>
HTML;

// Intro shown only on the applicant's copy (matches the Ninja Forms email on spibali.id).
// Word-paste markup like the title block: Gmail defaults everything else to
// arial 13px, so the Times New Roman 12pt spans are what make this block render
// larger and serif exactly like the original email.
const PENDAFTARAN_APPLICANT_INTRO = <<<'HTML'
<p class="MsoNormal" align="center" style="text-align:center"><span style="font-size:12.0pt;font-family:&quot;Times New Roman&quot;,serif">dapatkan beasiswa senilai 1.000.000 dengan mendaftar ulang dan bergabung menjadi mahasiswa Kampus SPI</span></p>
<p></p>
<p><b><span style="font-size:12.0pt;font-family:&quot;Times New Roman&quot;,serif">Persyaratan Pendaftaran Ulang</span></b></p>
<p><span style="font-size:11.0pt;font-family:&quot;Tahoma&quot;,sans-serif">&bull; Melakukan pembayaran Biaya Kuliah Tahap I sebesar Rp1.000.000 secara tunai atau transfer. (Pembayaran ini merupakan bagian dari total biaya perkuliahan.)</span></p>
<p><span style="font-size:12.0pt;font-family:&quot;Times New Roman&quot;,serif">&bull; Menyerahkan fotokopi Kartu Keluarga (KK), KTP, dan Akta Kelahiran, masing-masing 1 lembar. Dokumen dapat dikirim dalam bentuk PDF melalui WhatsApp untuk pendaftaran ulang online.</span></p>
<p><span style="font-size:12.0pt;font-family:&quot;Times New Roman&quot;,serif">&bull; Bagi yang telah memperoleh ijazah SMA/SMK, harap menyerahkan fotokopi atau dokumen PDF dari ijazah SMA/SMK sebanyak 1 lembar.</span></p>
<p></p>
HTML;

const PENDAFTARAN_TABLE_OPEN = <<<'HTML'
<table>
<colgroup>
<col style="width:20px">
<col style="width:350px">
<col style="width:20px">
<col style="width:155px">
<col style="width:200px">
<col style="width:20px">
<col style="width:155px"> </colgroup>
<tbody>
HTML;

const PENDAFTARAN_FOOTER = <<<'HTML'
</tbody>
</table>
</font>
HTML;

function pendaf_str(mixed $value): string
{
    return is_string($value) ? trim($value) : '';
}

function pendaf_esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pendaf_section_h4(string $title): string
{
    return '<tr>
<td colspan="7">
<h4>' . pendaf_esc($title) . '</h4>
</td>
</tr>';
}

function pendaf_spacer_row(): string
{
    return '<tr>
<td></td>
<td></td>
<td></td>
<td colspan="4"></td>
</tr>';
}

function pendaf_row(string $label, string $value, bool $mailto = false, bool $raw = false): string
{
    if ($mailto && $value !== '') {
        $escaped = $raw ? $value : pendaf_esc($value);
        $valueCell = '<a href="mailto:' . $escaped . '" target="_blank">' . $escaped . '</a>';
    } elseif ($raw) {
        $valueCell = $value;
    } else {
        $valueCell = pendaf_esc($value);
    }

    return '<tr>
<td></td>
<td>' . $label . '</td>
<td>:</td>
<td colspan="4">' . $valueCell . '</td>
</tr>';
}

function pendaf_row_pair(string $label1, string $value1, string $label2, string $value2, bool $raw = false): string
{
    $cell = static fn (string $v): string => $raw ? $v : pendaf_esc($v);

    return '<tr>
<td></td>
<td>' . $label1 . '</td>
<td>:</td>
<td>' . $cell($value1) . '</td>
<td>' . $label2 . '</td>
<td>:</td>
<td>' . $cell($value2) . '</td>
</tr>';
}

function pendaf_row_section_bold(string $label, string $value, bool $raw = false): string
{
    return '<tr>
<td colspan="2"><b>' . pendaf_esc($label) . '</b></td>
<td>:</td>
<td colspan="4">' . ($raw ? $value : pendaf_esc($value)) . '</td>
</tr>';
}

function pendaf_format_jurusan(string $value): string
{
    $value = preg_replace('/\s*\+\s*/', ' ', $value) ?? $value;

    return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
}

function pendaf_format_tempat_tanggal(string $tempat, string $tanggal): string
{
    if ($tempat !== '' && $tanggal !== '') {
        return $tempat . ', ' . $tanggal;
    }

    return $tempat !== '' ? $tempat : $tanggal;
}

function pendaf_format_fisik(string $tinggi, string $berat): string
{
    $parts = [];
    if ($tinggi !== '') {
        $parts[] = 'Tinggi Badan :' . pendaf_esc($tinggi);
    }
    if ($berat !== '') {
        $parts[] = 'Berat Badan : ' . pendaf_esc($berat);
    }

    return implode("\xc2\xa0 \xc2\xa0 ", $parts);
}

/** @param array<string, mixed> $data */
function pendaf_normalize(array $data): array
{
    return [
        'email' => pendaf_str($data['email'] ?? ''),
        'nama' => pendaf_str($data['nama_lengkap'] ?? ''),
        'jenisKelamin' => pendaf_str($data['jenis_kelamin'] ?? ''),
        'tempatTanggal' => pendaf_format_tempat_tanggal(
            pendaf_str($data['tempat_lahir'] ?? ''),
            pendaf_str($data['tanggal_lahir'] ?? ''),
        ),
        'alamat' => pendaf_str($data['alamat'] ?? ''),
        'telepon' => pendaf_str($data['telepon'] ?? ''),
        'whatsapp' => pendaf_str($data['whatsapp'] ?? ''),
        'agama' => pendaf_str($data['agama'] ?? ''),
        'fisik' => pendaf_format_fisik(
            pendaf_str($data['tinggi_badan'] ?? ''),
            pendaf_str($data['berat_badan'] ?? ''),
        ),
        'program' => pendaf_str($data['program'] ?? ''),
        'jurusan' => pendaf_format_jurusan(pendaf_str($data['jurusan'] ?? '')),
        'pendidikan' => pendaf_str($data['pendidikan_terakhir'] ?? ''),
        'sekolah' => pendaf_str($data['nama_sekolah'] ?? ''),
        'pengalaman1' => pendaf_str($data['pengalaman_1'] ?? ''),
        'pengalaman2' => pendaf_str($data['pengalaman_2'] ?? ''),
        'ayah' => pendaf_str($data['nama_ayah'] ?? ''),
        'ibu' => pendaf_str($data['nama_ibu'] ?? ''),
        'alamatOrtu' => pendaf_str($data['alamat_ortu'] ?? ''),
        'pekerjaanOrtu' => pendaf_str($data['pekerjaan_ortu'] ?? ''),
        'teleponOrtu' => pendaf_str($data['telepon_ortu'] ?? ''),
        'whatsappOrtu' => pendaf_str($data['whatsapp_ortu'] ?? ''),
        'namaDarurat' => pendaf_str($data['nama_darurat'] ?? ''),
        'alamatDarurat' => pendaf_str($data['alamat_darurat'] ?? ''),
        'teleponDarurat' => pendaf_str($data['telepon_darurat'] ?? ''),
        'whatsappDarurat' => pendaf_str($data['whatsapp_darurat'] ?? ''),
        'sumber' => pendaf_str($data['sumber_informasi'] ?? ''),
        'orientasi' => pendaf_str($data['orientasi_kerja'] ?? ''),
    ];
}

function pendaf_build_table_body(array $values): string
{
    return pendaf_section_h4('01. Data Pribadi')
        . pendaf_row('a. Email', $values['email'], true)
        . pendaf_row('b. Nama Lengkap', $values['nama'])
        . pendaf_row('c. Jenis Kelamin', $values['jenisKelamin'])
        . pendaf_row('d. Tempat/Tanggal Lahir', $values['tempatTanggal'])
        . pendaf_row('e. Alamat', $values['alamat'])
        . pendaf_row_pair('f.1. No. Telepon Aktif', $values['telepon'], 'f.2. No. Whatsapp Aktif', $values['whatsapp'])
        . pendaf_row('g. Agama', $values['agama'])
        . pendaf_row('h. Fisik', $values['fisik'], false, true)
        . pendaf_spacer_row()
        . pendaf_section_h4('02. Program & Jurusan Yang Dipilih')
        . pendaf_row('a. Program Yang Dipilih', $values['program'])
        . pendaf_row('b. Jurusan Yang Dipilih', $values['jurusan'])
        . pendaf_spacer_row()
        . pendaf_section_h4('03. Data Pendidikan / Training / Kerja')
        . pendaf_row('a. Pendidikan Terakhir', $values['pendidikan'])
        . pendaf_row('b. Nama Sekolah/Kelas/Jurusan', $values['sekolah'])
        . pendaf_row('c. Pengalaman Training / Kerja', $values['pengalaman1'])
        . '<tr>
<td></td>
<td>
<p>d. Pengalaman Training / Kerja</p>
<p>( jika lebih dari 1 )</p>
</td>
<td>:</td>
<td colspan="4">' . pendaf_esc($values['pengalaman2']) . '</td>
</tr>'
        . pendaf_spacer_row()
        . pendaf_section_h4('04. Data Orang Tua')
        . pendaf_row('a. Nama Ayah', $values['ayah'])
        . pendaf_row('b. Nama Ibu', $values['ibu'])
        . pendaf_row('c. Alamat Orang Tua', $values['alamatOrtu'])
        . pendaf_row('d. Pekerjaan Orang Tua', $values['pekerjaanOrtu'])
        . pendaf_row_pair('e.1. No. Telepon Aktif ', $values['teleponOrtu'], 'e.2. No. Whatsapp Aktif ', $values['whatsappOrtu'])
        . pendaf_spacer_row()
        . pendaf_section_h4('05. Data orang yang dapat dihubungi dalam keadaan darurat/emergency')
        . pendaf_row('a. Nama Kontak Darurat', $values['namaDarurat'])
        . pendaf_row('b. Alamat Kontak Darurat', $values['alamatDarurat'])
        . pendaf_row_pair('c.1. No. Telepon Aktif ', $values['teleponDarurat'], 'c.2. No. Whatsapp Aktif ', $values['whatsappDarurat'])
        . pendaf_spacer_row()
        . pendaf_row_section_bold('06. Sumber Informasi', $values['sumber'])
        . pendaf_row_section_bold('07. Orientasi Kerja', $values['orientasi']);
}

/** @param array<string, mixed> $data */
function build_pendaftaran_email_html(array $data): string
{
    return PENDAFTARAN_TITLE
        . PENDAFTARAN_TABLE_OPEN
        . pendaf_build_table_body(pendaf_normalize($data))
        . PENDAFTARAN_FOOTER;
}

/** @param array<string, mixed> $data */
function build_pendaftaran_email_applicant_html(array $data): string
{
    return PENDAFTARAN_TITLE
        . PENDAFTARAN_APPLICANT_INTRO
        . PENDAFTARAN_TABLE_OPEN
        . pendaf_build_table_body(pendaf_normalize($data))
        . PENDAFTARAN_FOOTER;
}

/** @param array<string, mixed> $data */
function build_pendaftaran_email_subject(array $data): string
{
    $nama = pendaf_str($data['nama_lengkap'] ?? '');

    return $nama !== '' ? 'Pendaftaran Mahasiswa Baru ( ' . $nama . ' )' : 'Pendaftaran Mahasiswa Baru';
}

/**
 * Post-submit panel HTML (matches Ninja Forms success_message on spibali.id/pendaftaran/).
 *
 * @param array<string, mixed> $data
 */
function build_pendaftaran_success_message_html(array $data, string $whatsapp = '6287761424284'): string
{
    $nama = pendaf_esc(pendaf_str($data['nama_lengkap'] ?? ''));
    $email = pendaf_esc(pendaf_str($data['email'] ?? ''));
    $wa = pendaf_esc(preg_replace('/\D+/', '', $whatsapp) ?: '6287761424284');

    return <<<HTML
<h1 style="text-align: center;color: #0d44b2;font-family: 'Roboto', sans-serif;font-weight: 900">Selamat, {$nama}!</h1>
<h2 style="text-align: center"><font color="#0d44b2" face="Roboto">Pendaftaran online dan booking kuota diskon biaya kuliah kamu di Sekolah Perhotelan Internasional (SPI) telah <strong>berhasil</strong>.</font></h2>
<h4 style="text-align: center;color: #0d44b2;font-family: 'Roboto', sans-serif;font-weight: 500">Terima kasih telah mengisi formulir pendaftaran online. Selanjutnya, kamu dapat segera melakukan <strong>pendaftaran ulang</strong> agar resmi terdaftar sebagai SPINERS dan mendapatkan potongan biaya kuliah sesuai program yang berlaku.</h4>
<h4 style="text-align: center;color: #0d44b2;font-family: 'Roboto', sans-serif;font-weight: 500"><strong>Semakin cepat melakukan pendaftaran ulang, semakin besar diskon biaya kuliah yang bisa kamu peroleh.</strong></h4>
<h4 style="text-align: center;color: #0d44b2;font-family: 'Roboto', sans-serif;font-weight: 500">Pendaftaran ulang dapat dilakukan <strong>secara offline maupun online</strong>. Untuk informasi lebih lanjut mengenai proses pendaftaran ulang, silakan hubungi kami melalui <strong><a href="https://wa.me/{$wa}">WhatsApp</a></strong>.</h4>
<h2 style="text-align: center"><font color="#0d44b2" face="Roboto">Persyaratan Pendaftaran Ulang</font></h2>
<div style="text-align: center;color: #4b4f58;font-family: Roboto, sans-serif;font-size: 15px;font-weight: 400">
<p style="margin: 0.5em 0">• Melakukan pembayaran <strong>Biaya Kuliah Tahap I</strong> sebesar <strong>Rp1.000.000</strong> secara tunai atau transfer. (Pembayaran ini merupakan bagian dari total biaya perkuliahan.)</p>
<p style="margin: 0.5em 0">• Menyerahkan fotokopi <strong>Kartu Keluarga (KK)</strong>, <strong>KTP</strong>, dan <strong>Akta Kelahiran</strong>, masing-masing <strong>1 lembar</strong>. Dokumen dapat dikirim dalam bentuk PDF melalui WhatsApp untuk pendaftaran ulang online.</p>
<p style="margin: 0.5em 0">• Bagi yang telah memperoleh ijazah SMA/SMK, harap menyerahkan <strong>fotokopi atau dokumen PDF dari ijazah SMA/SMK sebanyak 1 lembar</strong>.</p>
</div>
<hr style="max-width: 480px;margin: 1.5em auto;border: none;border-top: 1px solid #d0d4dc">
<p style="text-align: center"><strong>Formulir pendaftaran kamu telah berhasil dikirimkan ke {$email}</strong></p>
<p style="text-align: center">Terima kasih telah mendaftar di Sekolah Perhotelan Internasional (SPI)! Kami tunggu kehadiranmu untuk melanjutkan proses pendaftaran ulang. Sampai jumpa dan selamat datang, calon SPINERS!</p>
<div style="text-align: center;margin-top: 1em">
<a href="https://wa.me/{$wa}" class="button wp-block-getwid-advanced-heading header_beasiswa" style="background-color: #0d44b2;border: none;color: white;padding: 10px 50px;text-decoration: none;display: inline-block;font-size: 16px;margin: 2px;cursor: pointer">Kontak Whatsapp</a>
</div>

HTML;
}
