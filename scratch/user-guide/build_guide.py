import csv,json
from pathlib import Path
from docx import Document
from docx.shared import Inches,Pt,RGBColor
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT=Path(__file__).resolve().parents[2]
OUT=ROOT/'docs/usage/panduan-mobile'; IMG=OUT/'images'
accounts=json.loads(Path('C:/Users/bram/.codex/private-backups/stockopname/guide-account-snapshot.json').read_text(encoding='utf-8'))
byuser={r['username']:r for r in accounts}
regions={}
with (ROOT/'docs/usage/akun-checker-20261216.csv').open(encoding='utf-8-sig',newline='') as f:
 for r in csv.DictReader(f):
  live=byuser[r['username']]
  assert live['password']=='1234' and live['status']=='1'
  assert live['wilayah']==r['wilayah'] and live['tim']==r['tim']
  regions.setdefault(int(r['wilayah']),{'name':r['nama_lokasi']})[int(r['tim'])]=r['username']
assert len(regions)==15
doc=Document(); sec=doc.sections[0]
sec.page_width=Inches(8.5);sec.page_height=Inches(11)
sec.top_margin=sec.bottom_margin=Inches(.65)
sec.left_margin=sec.right_margin=Inches(.65)
sec.header_distance=sec.footer_distance=Inches(.25)
for name in ['Normal','Title','Heading 1','Heading 2','Header','Footer','Caption']:
 s=doc.styles[name];s.font.name='Times New Roman';s.font.color.rgb=RGBColor.from_string('17243A')
 s._element.rPr.rFonts.set(qn('w:eastAsia'),'Times New Roman')
 for attr in ['asciiTheme','hAnsiTheme','eastAsiaTheme','cstheme']:
  s._element.rPr.rFonts.attrib.pop(qn('w:'+attr),None)
 s.paragraph_format.space_after=Pt(6)
doc.styles['Normal'].font.size=Pt(12)
doc.styles['Normal'].paragraph_format.line_spacing=1.08
doc.styles['Title'].font.size=Pt(27)
doc.styles['Heading 1'].font.size=Pt(19)
doc.styles['Heading 2'].font.size=Pt(14)
doc.styles['Caption'].font.size=Pt(9)
for b in doc.styles['Title'].element.xpath('./w:pPr/w:pBdr/w:bottom'): b.set(qn('w:val'),'nil')
h=sec.header.paragraphs[0];h.text='KARISMA ERP   /   PANDUAN STOCK OPNAME';h.runs[0].font.size=Pt(9)
f=sec.footer.paragraphs[0];f.alignment=2
f.add_run('Internal - akun tercantum di lampiran     |     ')
fld=OxmlElement('w:fldSimple');fld.set(qn('w:instr'),'PAGE');f._p.append(fld)
f.runs[0].font.size=Pt(9)
doc.core_properties.title='Panduan Mobile Stock Opname - Inputer dan Supervisor'
doc.core_properties.subject='Scan QR Code, Input Manual, Opname Request dan akun wilayah'
doc.core_properties.author='KARISMA ERP'

def p(text='',bold=False,cell=None):
 x=(cell.add_paragraph() if cell is not None else doc.add_paragraph())
 x.add_run(text).bold=bold;return x
def bullet(text,cell=None):
 x=(cell.add_paragraph() if cell is not None else doc.add_paragraph())
 r=x.add_run('●  ');r.font.color.rgb=RGBColor.from_string('DC2626');x.add_run(text);return x
def step(n,title,text,cell):
 x=cell.add_paragraph();x.paragraph_format.space_before=Pt(9)
 r=x.add_run(str(n)+'  ');r.bold=True;r.font.color.rgb=RGBColor.from_string('DC2626')
 x.add_run(title).bold=True
 p(text,cell=cell)
def page(title,kicker):
 doc.add_page_break();doc.add_heading(title,level=1);p(kicker)
def screen(title,kicker,file,steps,notes=(),width=3.0):
 page(title,kicker)
 t=doc.add_table(rows=1,cols=2);t.autofit=False;t.columns[0].width=Inches(3.12);t.columns[1].width=Inches(4.08)
 a,b=t.rows[0].cells;a.width=Inches(3.12);b.width=Inches(4.08)
 for c in (a,b):
  c.vertical_alignment=0
  tcMar=OxmlElement('w:tcMar')
  for edge in ['top','left','bottom','right']:
   e=OxmlElement('w:'+edge);e.set(qn('w:w'),'60');e.set(qn('w:type'),'dxa');tcMar.append(e)
  c._tc.get_or_add_tcPr().append(tcMar)
 a.paragraphs[0].add_run().add_picture(str(IMG/file),width=Inches(width))
 a.paragraphs[0].paragraph_format.space_after=Pt(0)
 for n,title,text in steps:step(n,title,text,b)
 for text in notes:bullet(text,b)
 cap=doc.add_paragraph('Gambar tampilan aplikasi dalam ukuran ponsel. Nomor merah merujuk pada langkah di samping.',style='Caption')
 cap.paragraph_format.space_before=Pt(5)

doc.add_paragraph('PANDUAN MOBILE',style='Subtitle')
doc.add_paragraph('Stock Opname',style='Title')
doc.add_heading('Inputer dan Supervisor',level=1)
p('Ikuti urutan ini untuk setiap barang. Beralih ke tahap berikutnya hanya jika tahap sebelumnya tidak menemukan data yang benar.',True)
for n,title,text in [
 (1,'SCAN QR CODE - PRIORITAS UTAMA','Pindai QR pada kartu stok. Cocokkan nama barang, kemasan dan expired date dengan fisik. Jika cocok, hitung dan simpan.'),
 (2,'INPUT MANUAL - PILIHAN KEDUA','Gunakan jika QR tidak terbaca, tidak menemukan data, atau hasilnya tidak sesuai. Cari nama barang dan expired date yang tepat. Jika cocok, hitung dan simpan.'),
 (3,'OPNAME REQUEST - PILIHAN KETIGA','Gunakan jika input manual juga tidak menyediakan data yang benar, misalnya tanggal fisik belum tersedia. Ajukan request dan laporkan kepada supervisor untuk diteruskan ke admin.')]:
 x=doc.add_paragraph();r=x.add_run(str(n)+'  ');r.bold=True;r.font.color.rgb=RGBColor.from_string('DC2626');x.add_run(title).bold=True
 p(text)
bullet('Jangan memilih barang atau tanggal yang mirip untuk memaksakan penyimpanan.')
bullet('Jika nama barang tidak ditemukan juga di Opname Request, catat identitas barang dan hubungi supervisor/admin agar master dilengkapi.')
doc.add_heading('Pembagian tugas',level=2)
p('Inputer menghitung fisik dan menginput sesuai tim/wilayah. Supervisor memeriksa barang, memantau request dan mengarahkan hitung ulang. Admin memproses request yang menunggu persetujuan.')
doc.add_heading('Cara memakai buku',level=2)
p('Masuk dan inputer: halaman 2-7. Supervisor: halaman 8-12. Akun wilayah: halaman 13-15. Penanganan kendala: halaman 16. Kotak dan poin merah menandai bagian yang perlu diperhatikan.')
p('Edisi 25 Desember 2026. Mengacu pada aplikasi dan database lokal stockopname yang diperiksa pada tanggal tersebut. Lampiran memuat kredensial untuk distribusi internal.',False)

screen('Masuk dari ponsel','Gunakan akun sesuai wilayah dan Tim 1 atau Tim 2.', '01-login.png',[
 (1,'Isi username','Buka alamat aplikasi dari administrator, lalu ketik username pada lampiran akun.'),
 (2,'Isi password','Password akun inputer pada lampiran dan seluruh akun supervisor adalah 1234 pada saat panduan dibuat.'),
 (3,'Tekan Sign In','Inputer masuk ke Input Opname. Supervisor masuk ke Supervisi Opname.')],
 ['Alamat jaringan kantor yang didokumentasikan: https://10.10.10.26/stockopname/. Hubungkan ponsel ke jaringan kantor dan konfirmasikan alamat aktif kepada admin.',
 'Akses kamera memerlukan HTTPS yang dipercaya perangkat. Jika ada peringatan sertifikat, minta bantuan admin.',
 'Data stok memerlukan koneksi server. Bila login gagal, cek pengetikan dan status akun melalui admin.'])

screen('Inputer: mulai dari scan QR','Urutan wajib: Scan QR Code → Input Manual → Opname Request.', '02-inputer.png',[
 (1,'Periksa profil','Pastikan nama, Tim 1/Tim 2 dan wilayah sesuai penugasan. Jika salah, minta admin memperbaiki sebelum menginput.'),
 (2,'Tekan Scan','Izinkan kamera saat diminta oleh browser. Arahkan kamera ke satu QR pada kartu stok di rak atau palet.'),
 (3,'Beralih ke Input Manual bila perlu','Jika QR tidak terbaca, tidak menemukan data, atau menampilkan identitas yang tidak cocok, gunakan Input Manual.'),
 (4,'Request setelah manual gagal','Gunakan Opname Request hanya setelah pencarian manual tidak menemukan data yang benar.')],
 ['Bila muncul “Server tidak merespons”, periksa jaringan terlebih dahulu. Gangguan jaringan belum membuktikan data barang tidak ada.',
 'Jaga lensa bersih, cukup cahaya, dan hindari memindai beberapa QR sekaligus.'])

screen('Inputer: periksa hasil dan jumlah','Lakukan langkah ini setelah QR menemukan data yang sesuai.', '03-scan-hasil.png',[
 (1,'Cocokkan identitas fisik','Periksa nama barang, ukuran kemasan dan expired date. Bila berbeda, jangan simpan; lanjutkan pencarian manual.'),
 (2,'Masukkan hasil hitung','Qty Box untuk karton utuh. Qty Pcs Lepas untuk eceran di luar karton. Gunakan angka bulat 0 atau lebih.'),
 (3,'Periksa total PCS','Total = (Qty Box × isi per box/dimensi) + Qty Pcs Lepas. Contoh di gambar: 2 × 20 + 3 = 43 PCS.'),
 (4,'Tekan Input Opname','Tekan sekali dan tunggu pesan berhasil. Jangan mengulang simpan saat belum jelas apakah transaksi pertama tersimpan.')],
 ['Jika fisik sudah diperiksa dan benar-benar kosong, isi angka 0 secara eksplisit; jangan biarkan kedua kolom kosong.',
 'Jika isi per box salah/tidak tersedia, minta admin memperbaiki sebelum memakai Qty Box. Gambar menunjukkan contoh hasil pencarian kode QR dari data aplikasi.'])

screen('Inputer: pilihan kedua, manual','Gunakan saat scan QR belum menghasilkan data yang benar.', '04-manual.png',[
 (1,'Tekan Input Manual','Mode ini mencari data barang yang sudah tersedia di aplikasi.'),
 (2,'Pilih barang dan expired date','Cari nama barang, cocokkan kemasannya, lalu pilih tanggal yang persis sama dengan fisik. Jangan memilih tanggal terdekat.'),
 (3,'Isi Qty Box dan Qty Pcs Lepas','Hitung berdasarkan fisik dan periksa total. Contoh: 2 box × 20 + 3 pcs = 43 PCS.'),
 (4,'Simpan jika data cocok','Tekan Input Opname dan tunggu pesan berhasil. Pada versi ini, input manual yang berhasil langsung masuk hasil opname.')],
 ['Jika barang atau expired date yang benar tidak tersedia, lanjutkan ke Opname Request.',
 'Input manual bukan alasan untuk mengabaikan label fisik. Cocokkan barang, kemasan dan tanggal setiap kali.'])

screen('Inputer: pilihan ketiga, request','Lakukan setelah scan QR dan input manual tidak menemukan data yang benar.', '05-request.png',[
 (1,'Pilih nama barang','Tekan Opname Request, kemudian cari barang yang tepat. Jika namanya tetap tidak ada, hentikan pengisian dan laporkan kepada supervisor/admin.'),
 (2,'Pilih Expired Date','Pilih tanggal yang sesuai fisik, atau pilih Input tanggal baru jika tanggal yang benar belum tersedia.'),
 (3,'Isi tanggal baru bila diperlukan','Gunakan format dd/mm/yyyy, misalnya 15/06/2032. Pastikan tanggal berasal dari kemasan fisik.'),
 (4,'Isi jumlah lalu ajukan','Isi Qty Box dan/atau Qty Pcs Lepas, periksa total, lalu tekan Input Opname. Contoh gambar memakai 0 box dan 3 pcs.')],
 ['Request masuk antrean untuk diproses admin; jangan anggap sudah menjadi hasil opname resmi sebelum selesai diproses.',
 'Sampaikan nama barang, tanggal, jumlah, tim, wilayah dan alasan request kepada supervisor. Jangan mengajukan ulang request yang sama.',
 'Form saat ini tidak meminta nomor lot secara manual.'],width=2.6)

screen('Inputer: histori dan koreksi','Periksa histori sebelum mengulang input setelah koneksi bermasalah.', '06-histori.png',[
 (1,'Cari barang di Histori Input','Dari halaman Input Opname, tekan Histori Input. Ketik nama barang, lalu tekan ikon pencarian.')],
 ['Gambar menunjukkan histori Dewi yang masih kosong pada saat pengambilan gambar. Tidak ada transaksi contoh yang disimpan.',
 'Jika input biasa salah jumlah, cari barisnya, cocokkan tanggal, jumlah dan waktu. Gunakan Hapus hanya pada input yang benar-benar salah, lalu konfirmasi.',
 'Setelah penghapusan berhasil, tekan Kembali Input dan masukkan angka yang benar. Jika baris tidak tersedia atau Anda ragu, hubungi supervisor/admin.',
 'Input berulang dapat dijumlahkan. Jangan mengoreksi dengan menambahkan angka baru tanpa membereskan input yang salah.',
 'Untuk koreksi request yang menunggu admin, hubungi supervisor/admin dan sebutkan identitas request. Histori kosong bukan bukti request gagal terkirim.'])

screen('Supervisor: cek barang dengan QR','Terapkan prioritas QR saat memeriksa sampel barang di wilayah tugas.', '07-supervisor.png',[
 (1,'Pilih Scan','Periksa nama supervisor dan cakupan wilayah pada profil, lalu tekan Scan.'),
 (2,'Tekan Buka Scan','Izinkan kamera bila diminta. Pindai QR kartu stok dan cocokkan identitas, expired date serta isi per box dengan barang fisik.'),
 (3,'Buka Tracking Inputer','Gunakan tracking untuk menelusuri hasil Tim 1 dan Tim 2 di wilayah yang menjadi tanggung jawab Anda.')],
 ['Jika hasil scan tidak ditemukan atau tidak cocok, gunakan Input Manual untuk pengecekan.',
 'Menu cek supervisor digunakan untuk memeriksa referensi barang. Petugas inputer tetap mencatat hasil hitung melalui akunnya masing-masing.',
 'Jika manual juga tidak menemukan data yang benar, arahkan inputer melakukan Opname Request dan koordinasikan tindak lanjut dengan admin.'])

screen('Supervisor: cek manual bila QR gagal','Cocokkan data aplikasi dengan label fisik sebelum memberi arahan.', '08-supervisor-manual.png',[
 (1,'Pilih Input Manual dan barang','Cari nama/kode barang, lalu pastikan ukuran kemasan sesuai.'),
 (2,'Pilih expired date','Gunakan tanggal yang sama persis dengan barang di lapangan.'),
 (3,'Periksa hasil','Bandingkan nama, kode, expired date dan dimensi/isi per box yang tampil dengan fisik.')],
 ['Jika data cocok, arahkan inputer menggunakan Input Manual pada akunnya sendiri.',
 'Jika tanggal atau data yang benar belum ada, arahkan inputer melakukan request. Jika nama barang juga tidak tersedia di request, minta admin melengkapi master.',
 'Jangan menyuruh petugas memilih tanggal atau barang yang berbeda hanya agar input dapat disimpan.'])

screen('Supervisor: pantau request wilayah','Periksa pengajuan dan teruskan temuan kepada admin.', '09-request-supervisor.png',[
 (1,'Pilih Filter Wilayah','Pilih satu lokasi atau Semua Wilayah Supervisi. Pilihan mengikuti cakupan akun yang sedang login.'),
 (2,'Cari nama barang request','Ketik kata kunci lalu tekan ikon pencarian. Cocokkan pengajuan dengan catatan petugas dan barang fisik.'),
 (3,'Baca daftar dan statusnya','Jika ada request, periksa barang, expired date, petugas, wilayah serta jumlah. Status pada tampilan ini adalah Menunggu proses admin.')],
 ['Gambar menunjukkan tidak ada request pada cakupan yang dipilih. Ubah filter atau kata kunci jika request yang dicari belum terlihat.',
 'Koordinasikan pengajuan yang valid kepada admin untuk diproses. Jika data salah, jelaskan koreksi yang diperlukan kepada admin dan inputer.',
 'Pantau sampai proses admin selesai. Jangan meminta inputer mengulang request yang sama hanya karena belum diproses.'])

screen('Supervisor: temukan selisih tim','Buka Tracking Inputer dari halaman Supervisi Opname.', '10-tracking.png',[
 (1,'Pilih wilayah supervisi','Pastikan lokasi sesuai area yang akan diperiksa.'),
 (2,'Cari nama atau kode barang','Masukkan kata kunci dan tekan ikon pencarian untuk mempersempit daftar.'),
 (3,'Pilih status RE-CHECK','Filter ini menampilkan hasil yang perlu diperiksa kembali. Gunakan SAMA untuk melihat baris yang telah cocok.'),
 (4,'Periksa daftar barang','Cocokkan nama dan expired date sebelum meminta petugas menghitung ulang.')],
 ['Pada layar ponsel, sebagian kolom disembunyikan menjadi rincian baris. Tekan ikon tambah biru di sebelah kiri nama barang.',
 'RE-CHECK dapat terjadi karena salah satu tim belum menginput. Pastikan kelengkapan kedua tim sebelum menyimpulkan selisih fisik.'])

screen('Supervisor: buka rincian dan hitung ulang','Gunakan detail baris agar Qty Tim 2 dan status terbaca di ponsel.', '11-tracking-detail.png',[
 (1,'Pastikan filter sesuai','Tetap di wilayah dan status yang hendak ditindaklanjuti.'),
 (2,'Baca rincian baris','Tekan ikon tambah biru di kiri nama barang. Rincian membuka Qty Tim 2 dan Status; ikon berubah menjadi minus merah untuk menutupnya.')],
 ['Contoh gambar memperlihatkan Tim 1 = 50, Tim 2 = 0, dengan status RE-CHECK. Periksa apakah Tim 2 sudah menghitung dan menyimpan.',
 'Minta masing-masing tim memeriksa barang, kemasan, tanggal, jumlah box dan pcs lepas. Gunakan hasil hitung fisik sebagai dasar koreksi.',
 'Inputer memperbaiki salah inputnya melalui histori bila tersedia; koreksi lanjutan dikoordinasikan dengan admin.',
 'Muat ulang tracking sesudah perbaikan. Pastikan hasil sesuai dan request terkait telah ditindaklanjuti sebelum wilayah dinyatakan selesai.'])

def table(headers,rows,widths=None):
 t=doc.add_table(rows=1,cols=len(headers));t.style='Table Grid';t.autofit=False
 if widths:
  for c,w in zip(t.columns,widths):c.width=Inches(w)
  for c,w in zip(t.rows[0].cells,widths):c.width=Inches(w)
 for i,h in enumerate(headers):t.rows[0].cells[i].text=h
 rep=OxmlElement('w:tblHeader');t.rows[0]._tr.get_or_add_trPr().append(rep)
 for c in t.rows[0].cells:
  sh=OxmlElement('w:shd');sh.set(qn('w:fill'),'E8EDF3');c._tc.get_or_add_tcPr().append(sh)
  for r in c.paragraphs[0].runs:r.bold=True
 for row in rows:
  cells=t.add_row().cells
  if widths:
   for c,w in zip(cells,widths):c.width=Inches(w)
  for c,txt in zip(cells,row):
   c.text=str(txt)
   for para in c.paragraphs:
    para.paragraph_format.space_after=Pt(5);para.paragraph_format.space_before=Pt(5)
    for r in para.runs:r.font.size=Pt(11)
  pr=cells[0]._tc.getparent().get_or_add_trPr();ns=OxmlElement('w:cantSplit');pr.append(ns)
 return t
def supervisor_for(i):
 return next(u for u,r in byuser.items() if u.startswith('supervisor') and u!='supervisor' and str(i) in str(r['wilayah_id']).split(','))
for start,end in [(1,8),(9,15)]:
 page(f'Akun inputer wilayah {start}-{end}','Gunakan username sesuai nama petugas, tim dan wilayah penugasan.')
 p('Password seluruh akun inputer pada tabel: 1234',True)
 rows=[]
 for i in range(start,end+1):
  r=regions[i];rows.append([str(i)+'\n'+r['name'],r[1]+'\n1234',r[2]+'\n1234',supervisor_for(i)])
 table(['Wilayah dan lokasi','Tim 1\nUsername / password','Tim 2\nUsername / password','Supervisor'],rows,[3.0,1.45,1.45,1.3])
 bullet('Akun wilayah 14: nila14 (Tim 1) dan ahmad14 (Tim 2). Akun wilayah 15: anam15 (Tim 1) dan lia15 (Tim 2). Nama petugas Nia tetap Nia; username-nya nila14.')
 bullet('Satu akun mewakili petugas, tim dan wilayah. Jangan meminjam akun tim atau wilayah lain.')
 p('Akun pada tabel telah dicocokkan dengan profil aktif di database lokal pada 25 Desember 2026. Password telah diverifikasi tanpa mengubah password inputer.',False)

page('Akun supervisor','Password kedelapan akun berikut sudah diubah menjadi 1234 sesuai instruksi pemilik aplikasi.')
rows=[]
for u in ['supervisor'+str(i) for i in range(1,8)]+['supervisor']:
 r=byuser[u];assert r['password']=='1234'
 rows.append([u,r['nm_karyawan'],r['wilayah_id'].replace(',',', ') if r['wilayah_id'] else 'Tidak ditugaskan','1234'])
table(['Username','Nama akun','Wilayah supervisi','Password'],rows,[1.6,1.7,2.7,1.2])
bullet('supervisor1: wilayah 1-4; supervisor2: 5-7; supervisor3: 8-10; supervisor4: 11-13; supervisor7: 14-15. Cakupan supervisor5 dan supervisor6 dikosongkan. Akun supervisor tetap mencakup wilayah 1-15.')
bullet('Pembaruan password dilakukan pada database lokal stockopname. Jika menggunakan server atau salinan database lain, administrator perlu memastikan akun pada server tujuan sesuai.')
bullet('Lampiran berisi password: distribusikan hanya kepada petugas yang berwenang. Simpan setiap akun sesuai penugasan.')
doc.add_heading('Serah terima akhir wilayah',level=2)
for text in ['Pastikan kedua tim telah memeriksa seluruh barang yang ditugaskan, termasuk barang dengan hasil 0.',
 'Pastikan setiap RE-CHECK memiliki tindak lanjut; jangan sekadar menyamakan angka tanpa hitung fisik.',
 'Sampaikan request yang masih menunggu dan data master yang perlu diperbaiki kepada admin.',
 'Logout setelah selesai, terutama bila ponsel digunakan bergantian.']:bullet(text)

page('Jika menemui kendala','Gunakan tindakan berikut tanpa melompati urutan kerja.')
table(['Kondisi','Tindakan'],[
 ['QR tidak terbaca / data QR tidak ditemukan','Perbaiki posisi dan cahaya. Jika tetap gagal, gunakan Input Manual.'],
 ['Hasil QR berbeda dari fisik','Jangan simpan. Cari data yang benar melalui Input Manual.'],
 ['Barang / tanggal manual tidak cocok','Gunakan Opname Request. Jika nama barang tidak ada juga di request, laporkan kepada supervisor/admin.'],
 ['Total tidak sesuai isi karton','Periksa Qty Box, Qty Pcs Lepas dan dimensi. Minta admin memperbaiki data isi box sebelum menyimpan jumlah box.'],
 ['Tombol Input Opname belum aktif','Lengkapi barang dan tanggal sesuai mode. Pada request tanggal baru, gunakan tanggal valid dengan format dd/mm/yyyy.'],
 ['Server tidak merespons saat simpan','Periksa koneksi. Cek histori untuk input biasa, atau koordinasikan status request dengan admin sebelum mengulang.'],
 ['RE-CHECK pada tracking','Buka rincian dengan ikon tambah. Periksa kelengkapan kedua tim dan arahkan hitung ulang jika perlu.'],
 ['Kamera tidak tersedia','Pastikan kamera diizinkan dan HTTPS dipercaya. Minta admin membantu konfigurasi perangkat.']
],[2.45,4.75])
doc.add_heading('Catatan lapangan yang perlu disampaikan',level=2)
p('Nama/kode barang, ukuran kemasan, expired date, Qty Box, Qty Pcs Lepas, nama petugas, tim, wilayah, waktu kejadian dan pesan yang tampil. Sertakan foto label fisik bila dibutuhkan untuk pencocokan oleh supervisor/admin.')
bullet('Patokan kerja: QR terlebih dahulu; manual jika QR gagal; request jika manual juga tidak menemukan data yang benar.')
doc.save(OUT/'Panduan_Mobile_Inputer_dan_Supervisor.docx')
print('DOCX dibuat:',OUT/'Panduan_Mobile_Inputer_dan_Supervisor.docx')
