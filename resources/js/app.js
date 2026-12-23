// Livewire 3 bundles Alpine.js automatically; avoid importing a duplicate Alpine instance.

const initializedForms = new WeakSet();

function setupAccount() {
    const account = document.querySelector('form[data-user-account]');
    if (!account || initializedForms.has(account)) return;
    initializedForms.add(account);
    const roles = [...account.querySelectorAll('[name="role_ids[]"]')];
    const count = account.querySelector('[data-roles-count]');
    const { password, password_confirmation: confirmation, username } = account.elements;

    function validateAccount() {
        const selected = roles.filter(role => role.checked).length;
        count.textContent = selected + ' peran dipilih';
        roles[0]?.setCustomValidity(selected ? '' : 'Pilih minimal satu peran untuk pengguna.');
        if (!password) return;

        const duplicate = username.value.trim().toLowerCase() === account.dataset.userAccount.toLowerCase();
        username.setCustomValidity(duplicate ? 'Ini username akun Anda. Gunakan username baru.' : '');
        confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value
            ? 'Konfirmasi kata sandi tidak sama.' : '');
    }

    account.addEventListener('input', validateAccount);
    account.addEventListener('change', validateAccount);
    window.addEventListener('pageshow', validateAccount);
    document.addEventListener('livewire:navigating', () => window.removeEventListener('pageshow', validateAccount), { once: true });
    validateAccount();
}

setupAccount();
document.addEventListener('livewire:navigated', setupAccount);
