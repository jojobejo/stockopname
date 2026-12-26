"""Build independent role guides using the reviewed original chapter content."""
import ast
from pathlib import Path

HERE=Path(__file__).resolve().parent
source=(HERE/'build_guide.py').read_text(encoding='utf-8')
tree=ast.parse(source)
setup=source[:source.index("doc.add_paragraph('PANDUAN MOBILE'")]
screen_calls=[]
definitions={}
roster=None
for node in tree.body:
 if isinstance(node,ast.FunctionDef):definitions[node.name]=node
 if isinstance(node,ast.Expr) and isinstance(node.value,ast.Call) and isinstance(node.value.func,ast.Name) and node.value.func.id=='screen':
  screen_calls.append(node.value)
 if isinstance(node,ast.For) and isinstance(node.target,ast.Tuple):
  if [getattr(n,'id','') for n in node.target.elts]==['start','end']:roster=node

def execute(node,env):
 exec(compile(ast.Module(body=[node],type_ignores=[]),str(HERE/'build_guide.py'),'exec'),env)

for role in ['Inputer','Supervisor']:
 env={'__file__':str(HERE/'build_guide.py')}
 exec(compile(setup,str(HERE/'build_guide.py'),'exec'),env)
 execute(definitions['table'],env);execute(definitions['supervisor_for'],env)
 doc,p,bullet,page,table,screen=[env[n] for n in ['doc','p','bullet','page','table','screen']]
 doc.core_properties.title='Panduan Mobile Stock Opname - '+role
 doc.core_properties.subject='Panduan '+role+' dan daftar akun terbaru'
 h=doc.sections[0].header.paragraphs[0]
 h.runs[0].text='KARISMA ERP   /   BUKU '+role.upper()
 doc.add_paragraph('PANDUAN MOBILE',style='Subtitle')
 doc.add_paragraph('Stock Opname',style='Title')
 doc.add_heading('Buku '+role,level=1)
 p('Ikuti hierarki kerja: Scan QR Code → Input Manual → Opname Request.',True)
 if role=='Inputer':
  intro='Buku ini untuk petugas Tim 1 dan Tim 2 yang menghitung fisik dan mencatat hasil opname sesuai wilayah penugasan.'
  steps=[
   ('1  SCAN QR CODE - PRIORITAS UTAMA','Pindai QR kartu stok. Cocokkan nama, kemasan dan expired date dengan fisik sebelum menghitung dan menyimpan.'),
   ('2  INPUT MANUAL - PILIHAN KEDUA','Gunakan jika QR tidak terbaca, data tidak ditemukan, atau hasil QR tidak sesuai. Cari barang dan tanggal yang benar.'),
   ('3  OPNAME REQUEST - PILIHAN KETIGA','Jika manual juga tidak menemukan data yang benar, ajukan request dari akun sendiri. Laporkan kepada supervisor untuk tindak lanjut admin.')]
  contents='Login: halaman 2. Scan QR, jumlah, manual, request dan histori: halaman 3-7. Akun 15 wilayah: halaman 8-9. Kendala dan pengecekan akhir: halaman 10.'
 else:
  intro='Buku ini untuk supervisor yang memeriksa sampel barang, memantau request dan membandingkan hasil Tim 1 dengan Tim 2 sesuai cakupan wilayahnya.'
  steps=[
   ('1  CEK DENGAN SCAN QR CODE','Utamakan QR saat memeriksa barang di rak atau palet. Cocokkan identitas dan isi per box dengan barang fisik.'),
   ('2  CEK MANUAL BILA QR GAGAL','Jika QR tidak menemukan data yang benar, gunakan Input Manual untuk mencari dan memeriksa referensi barang serta expired date.'),
   ('3  ARAHKAN REQUEST BILA MANUAL GAGAL','Jika manual juga tidak menemukan data yang benar, arahkan inputer mengajukan Opname Request. Periksa pengajuan dan koordinasikan prosesnya dengan admin.')]
  contents='Login: halaman 2. Cek QR/manual, pemantauan request dan tracking tim: halaman 3-7. Akun inputer per wilayah: halaman 8-9. Akun/cakupan supervisor: halaman 10. Kendala dan serah terima: halaman 11.'
 p(intro)
 for title,text in steps:
  x=p();r=x.add_run(title);r.bold=True;r.font.color.rgb=env['RGBColor'].from_string('DC2626');p(text)
 bullet('Jangan memilih barang atau tanggal yang mirip untuk memaksakan penyimpanan. Jika nama barang tidak tersedia juga di request, minta admin melengkapi master.')
 if role=='Supervisor':bullet('Supervisor memeriksa dan mengoordinasikan. Inputer mencatat hasil fisik melalui akunnya; admin memproses request yang menunggu persetujuan.')
 else:bullet('Pastikan profil, tim dan wilayah benar. Cek histori atau status request sebelum mengulang pengiriman ketika jaringan bermasalah.')
 doc.add_heading('Cara memakai buku',level=2);p(contents)
 p('Kotak, nomor dan poin merah menandai bagian yang perlu diperhatikan. Gambar mempertahankan tampilan mobile dari aplikasi.')
 p('Edisi 25 Desember 2026. Daftar akun dan cakupan dicocokkan kembali dengan database lokal. Buku memuat kredensial untuk penggunaan internal petugas berwenang.')
 for call in screen_calls:
  args=[ast.literal_eval(x) for x in call.args];kwargs={x.arg:ast.literal_eval(x.value) for x in call.keywords}
  filename=args[2]
  if filename=='01-login.png':
   args[0]='Masuk sebagai '+role
   args[1]='Gunakan akun '+('sesuai wilayah dan Tim 1 atau Tim 2.' if role=='Inputer' else 'supervisor sesuai cakupan wilayah tugas.')
   args[3]=[(1,'Isi username','Buka alamat aplikasi dari administrator, lalu ketik username pada lampiran akun '+role.lower()+'.'),
    (2,'Isi password','Password akun '+role.lower()+' yang tercantum pada lampiran adalah 1234 saat buku ini disusun.'),
    (3,'Tekan Sign In','Anda masuk ke halaman '+('Input Opname. Periksa nama, tim dan wilayah.' if role=='Inputer' else 'Supervisi Opname. Periksa nama dan cakupan wilayah.'))]
  elif (role=='Inputer' and filename not in ['02-inputer.png','03-scan-hasil.png','04-manual.png','05-request.png','06-histori.png']) or (role=='Supervisor' and filename not in ['07-supervisor.png','08-supervisor-manual.png','09-request-supervisor.png','10-tracking.png','11-tracking-detail.png']):continue
  screen(*args,**kwargs)
 execute(roster,env)
 if role=='Supervisor':
  page('Akun dan cakupan supervisor','Pilih akun sesuai penugasan. Password seluruh akun pada tabel: 1234.')
  rows=[]
  for u in ['supervisor'+str(i) for i in range(1,8)]+['supervisor']:
   r=env['byuser'][u];assert r['password']=='1234' and r['status']=='1'
   rows.append([u,r['nm_karyawan'],r['wilayah_id'].replace(',',', ') if r['wilayah_id'] else 'Tidak ditugaskan','1234'])
  table(['Username','Nama akun','Wilayah supervisi','Password'],rows,[1.6,1.7,2.7,1.2])
  for text in [
   'supervisor1: wilayah 1-4; supervisor2: 5-7; supervisor3: 8-10; supervisor4: 11-13; supervisor7: 14-15.',
   'Cakupan supervisor5 dan supervisor6 dikosongkan. Akun supervisor umum tetap mencakup wilayah 1-15.',
   'Muat ulang Supervisi Opname setelah cakupan berubah. Pilihan wilayah mengikuti akun yang sedang login.',
   'Akun inputer pada halaman 8-9 dipakai petugas sesuai tim dan wilayah. Supervisor mengawasi melalui akun supervisornya sendiri.',
   'Daftar ini berlaku pada database lokal yang diperiksa. Untuk server lain, administrator perlu memastikan akun dan cakupannya sesuai.']:bullet(text)
  doc.add_heading('Tanggung jawab supervisor',level=2)
  p('Periksa kecocokan data dengan fisik, tinjau request, pastikan kedua tim selesai menghitung, dan tindak lanjuti RE-CHECK berdasarkan hasil hitung ulang. Koordinasikan koreksi atau data master yang belum tersedia dengan admin.')
 else:
  # Remove the supervisor-specific password table from this role guide by design.
  pass
 page('Kendala dan '+('pengecekan akhir' if role=='Inputer' else 'serah terima wilayah'),'Gunakan langkah berikut sesuai peran Anda.')
 if role=='Inputer':
  issues=[
   ['QR tidak terbaca / data tidak cocok','Perbaiki posisi dan cahaya. Jika tetap gagal atau hasilnya berbeda dari fisik, gunakan Input Manual.'],
   ['Manual tidak menemukan data benar','Gunakan Opname Request. Jika nama barang juga tidak ada, laporkan kepada supervisor/admin.'],
   ['Total tidak sesuai isi karton','Periksa box, pcs lepas dan dimensi. Minta admin memperbaiki isi box sebelum menyimpan jumlah box.'],
   ['Tombol simpan belum aktif','Lengkapi barang dan tanggal sesuai mode. Tanggal baru memakai format dd/mm/yyyy.'],
   ['Server tidak merespons saat simpan','Periksa jaringan. Cek histori untuk input biasa atau status request melalui admin sebelum mengirim ulang.'],
   ['Salah input','Periksa baris histori, hapus input yang salah bila tersedia, lalu input ulang. Jangan menambahkan input koreksi tanpa membereskan input lama.'],
   ['Kamera tidak tersedia','Pastikan izin kamera dan HTTPS dipercaya perangkat. Minta bantuan admin.']]
 else:
  issues=[
   ['QR tidak cocok dengan fisik','Gunakan pengecekan manual. Jika data benar belum tersedia, arahkan inputer membuat request dan hubungi admin.'],
   ['Request tidak terlihat','Periksa filter wilayah dan nama barang. Cocokkan wilayah akun inputer dengan cakupan supervisor.'],
   ['Request masih menunggu admin','Periksa identitas dan jumlahnya, lalu koordinasikan tindak lanjut admin. Jangan meminta request ganda.'],
   ['Status RE-CHECK','Buka rincian baris dengan ikon tambah. Pastikan kedua tim sudah menginput; arahkan hitung ulang fisik bila perlu.'],
   ['Kolom Tim 2 tidak terlihat di HP','Tekan ikon tambah biru di kiri nama barang untuk membuka Qty Tim 2 dan status.'],
   ['Tidak ada wilayah penugasan','Periksa akun yang dipakai. Supervisor5-6 saat ini tidak ditugaskan. Koordinasikan perubahan cakupan dengan admin.'],
   ['Kamera atau server bermasalah','Periksa jaringan, izin kamera dan HTTPS perangkat. Minta bantuan admin bila perlu.']]
 table(['Kondisi','Tindakan'],issues,[2.45,4.75])
 doc.add_heading('Sebelum selesai',level=2)
 for text in ([
  'Pastikan barang, expired date dan total yang disimpan sesuai hasil hitung fisik, termasuk hasil 0 bila benar-benar kosong.',
  'Sampaikan request yang belum diproses atau data master yang salah kepada supervisor. Sebutkan barang, tanggal, jumlah, tim, wilayah dan pesan yang muncul.',
  'Logout setelah selesai. Gunakan username terbaru nila14, ahmad14, anam15 dan lia15 sesuai penugasan; password tetap 1234.'] if role=='Inputer' else [
  'Pastikan kedua tim selesai memeriksa barang yang ditugaskan, termasuk barang dengan hasil 0.',
  'Tindak lanjuti setiap RE-CHECK dengan pemeriksaan kelengkapan dan hitung fisik. Jangan hanya menyamakan angka.',
  'Sampaikan request yang masih menunggu serta perbaikan master kepada admin. Muat ulang tracking setelah koreksi, lalu logout setelah selesai.']):bullet(text)
 output=env['OUT']/('Panduan_Mobile_'+role+'.docx');doc.save(output)
 print(output)
