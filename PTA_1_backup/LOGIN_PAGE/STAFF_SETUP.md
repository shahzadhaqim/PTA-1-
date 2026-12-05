# Pendaftaran akaun staf

- Jika belum ada Admin, buka `LOGIN_PAGE/register_staff.php` melalui `localhost` dan daftar akaun Admin pertama.
- Selepas Admin log masuk, pilih **Daftar akaun staf** pada menu sisi Admin untuk mendaftarkan akaun Admin atau Pensyarah tambahan.
- Password awal akaun staf ialah empat digit terakhir IC dan disimpan sebagai hash.
- Pendaftaran staf tambahan memerlukan sesi Admin yang sah; pelawat biasa tidak boleh memilih role Admin atau Pensyarah sendiri.
- Akaun staf disimpan berasingan daripada akaun Alumni supaya emel atau IC yang sama tidak menyebabkan ralat pertindihan.
