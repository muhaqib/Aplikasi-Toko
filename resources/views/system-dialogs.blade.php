<dialog x-ref="exit" class="system-dialog text-center" aria-labelledby="exit-title">
<h2 id="exit-title">Keluar Aplikasi</h2>
<form method="post" action="/logout" class="pad">
@csrf
<p>Anda yakin akan keluar dari aplikasi?</p>
<div class="flex justify-center gap-3 mt-5"><button class="red">Ya, Keluar!</button><button type="button" class="green" autofocus @click="$refs.exit.close()">Tidak</button></div>
</form>
</dialog>
<dialog id="password-dialog" class="system-dialog" aria-labelledby="pw-title" x-data="settings({})" @close="message=error='';$el.querySelector('form').reset()">
<h2 id="pw-title">Ganti Password</h2>
<form class="pad" @submit.prevent="submit($el,'/akun/password')">
@csrf
<label>Password saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
<label>Password baru<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label>Konfirmasi password baru<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
<p role="alert" x-text="error"></p><p role="status" class="text-green-700" x-text="message"></p>
<div class="flex justify-end gap-2 mt-4"><button type="button" class="gray" @click="$el.closest('dialog').close()">Tutup</button><button class="green" :disabled="busy">Simpan Password</button></div>
</form>
</dialog>
