<?php

namespace App\Controllers;

use App\Libraries\RekapService;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** F11 - Laporan per kelas/prodi/periode; ekspor Excel dan PDF (format daftar hadir). */
class Laporan extends BaseController
{
    private function dosen(): ?array
    {
        $u = session()->get('user');
        return db_connect()->table('dosen')->where('user_id', $u['id'])->get()->getRowArray();
    }

    private function tanggal(string $kunci): ?string
    {
        $v = trim((string) $this->request->getGet($kunci));
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return $v;
    }

    private function periodeTeks(?string $dari, ?string $sampai): string
    {
        if (! $dari && ! $sampai) {
            return 'Semua pertemuan';
        }
        return ($dari ?: 'awal') . ' s.d. ' . ($sampai ?: 'sekarang');
    }

    /** Data untuk satu jadwal sesuai parameter URL, atau null bila tidak boleh/tidak ada. */
    private function dataLaporan(): ?array
    {
        $db = db_connect();
        $j  = RekapService::jadwalBoleh($db, session()->get('user'), $this->dosen(), (int) $this->request->getGet('jadwal'));
        if (! $j) {
            return null;
        }
        $dari   = $this->tanggal('dari');
        $sampai = $this->tanggal('sampai');
        $d = RekapService::bangun($db, $j, $dari, $sampai);
        $d['dari']    = $dari;
        $d['sampai']  = $sampai;
        $d['periode'] = $this->periodeTeks($dari, $sampai);
        return $d;
    }

    public function index()
    {
        $db     = db_connect();
        $user   = session()->get('user');
        $dosen  = $this->dosen();
        $daftar = RekapService::daftarJadwal($db, $user, $dosen);
        $dari   = $this->tanggal('dari');
        $sampai = $this->tanggal('sampai');

        // Ringkasan per kelas (cakupan kelas/prodi) untuk periode terpilih
        $ringkasan = [];
        foreach ($daftar as $j) {
            $x = RekapService::bangun($db, $j, $dari, $sampai);
            $ringkasan[] = [
                'id' => $j['id'], 'prodi' => $j['prodi'], 'kelas' => $j['kelas'], 'mk' => $j['mk'],
                'sesi' => $x['total'], 'mhs' => count($x['baris']), 'rata' => $x['rata'], 'rendah' => $x['rendah'],
            ];
        }

        $detail = (int) $this->request->getGet('jadwal') ? $this->dataLaporan() : null;

        return view('laporan/index', [
            'daftar' => $daftar, 'ringkasan' => $ringkasan, 'detail' => $detail,
            'jadwalId' => (int) $this->request->getGet('jadwal'), 'dari' => $dari, 'sampai' => $sampai,
        ]);
    }

    public function excel()
    {
        $d = $this->dataLaporan();
        if (! $d) {
            return redirect()->to('/laporan')->with('error', 'Pilih jadwal terlebih dahulu.');
        }
        if (! class_exists(Spreadsheet::class)) {
            return redirect()->to('/laporan')->with('error', 'Pustaka PhpSpreadsheet belum dipasang. Jalankan: composer require phpoffice/phpspreadsheet');
        }

        $j  = $d['j'];
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Daftar Hadir');

        $sh->setCellValue('A1', 'DAFTAR HADIR MAHASISWA - POLITEKNIK NUSANTARA');
        $sh->setCellValue('A2', 'Program studi: ' . $j['prodi']);
        $sh->setCellValue('A3', 'Mata kuliah: ' . $j['mk'] . '    Kelas: ' . $j['kelas']);
        $sh->setCellValue('A4', 'Dosen pengampu: ' . $j['dosen']);
        $sh->setCellValue('A5', 'Periode: ' . $d['periode'] . '    Sesi selesai: ' . $d['total']);
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $kolom = ['No', 'NIM', 'Nama'];
        foreach ($d['sesi'] as $s) {
            $kolom[] = 'P' . $s['pertemuan_ke'];
        }
        array_push($kolom, 'Hadir', 'Total sesi', 'Persen (%)');

        $baris = 7;
        foreach ($kolom as $i => $teks) {
            $sh->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $baris, $teks);
        }

        $no = 1;
        foreach ($d['baris'] as $b) {
            $baris++;
            $sel = [$no++, $b['nim'], $b['nama']];
            foreach ($d['sesi'] as $s) {
                $st = $b['sel'][$s['id']];
                $sel[] = $st ? RekapService::HURUF[$st] : '-';
            }
            array_push($sel, $b['hadir'], $d['total'], $b['persen'] ?? '-');
            foreach ($sel as $i => $nilai) {
                $sh->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($i + 1) . $baris,
                    $nilai,
                    ($i === 1 || is_string($nilai)) ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                );
            }
        }
        $akhir = Coordinate::stringFromColumnIndex(count($kolom));
        $sh->getStyle("A7:{$akhir}7")->applyFromArray([
            'font'      => ['bold' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sh->getStyle("A7:{$akhir}{$baris}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sh->getStyle('A8:A' . $baris)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (range(4, count($kolom)) as $i) {
            $sh->getStyle(Coordinate::stringFromColumnIndex($i) . '8:' . Coordinate::stringFromColumnIndex($i) . $baris)
               ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sh->getColumnDimension('A')->setWidth(5);
        $sh->getColumnDimension('B')->setWidth(14);
        $sh->getColumnDimension('C')->setWidth(28);
        for ($i = 4; $i <= count($kolom); $i++) {
            $sh->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(11);
        }

        ob_start();
        (new Xlsx($ss))->save('php://output');
        $isi = ob_get_clean();

        return $this->response->download('daftar_hadir_' . $this->namaBerkas($j) . '.xlsx', $isi);
    }

    public function pdf()
    {
        $d = $this->dataLaporan();
        if (! $d) {
            return redirect()->to('/laporan')->with('error', 'Pilih jadwal terlebih dahulu.');
        }
        if (! class_exists(Dompdf::class)) {
            return redirect()->to('/laporan')->with('error', 'Pustaka Dompdf belum dipasang. Jalankan: composer require dompdf/dompdf');
        }

        $d['huruf']   = RekapService::HURUF;
        $d['tanggal'] = date('d-m-Y');

        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('laporan/pdf', $d));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="daftar_hadir_' . $this->namaBerkas($d['j']) . '.pdf"')
            ->setBody($dompdf->output());
    }

    private function namaBerkas(array $j): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '_', $j['mk'] . '_' . $j['kelas']);
    }
}
