# Import pending: abaikan duplikat

Parser meneruskan semua baris valid ke model. Model melewati duplikat berdasarkan faktur + nama ternormalisasi + expired, baik di file maupun database. Baris pertama dipakai; data lama tidak diubah. Faktur berbeda tetap diimpor. Respons menyediakan imported, skipped, unmatched. Semua duplikat menghasilkan sukses dengan imported=0. Kesalahan format/kuantitas pada data baru tetap membatalkan impor.
