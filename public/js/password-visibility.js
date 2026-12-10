for (const input of document.querySelectorAll('input[type="password"]:not([readonly]):not(:disabled)')) {
    const field = document.createElement('div');
    field.className = 'password-field';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    button.setAttribute('aria-label', 'Mostrar contraseña');

    const icon = document.createElement('span');
    icon.className = 'password-eye';
    icon.setAttribute('aria-hidden', 'true');
    button.append(icon);

    input.before(field);
    field.append(input, button);

    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.classList.toggle('password-visible', visible);
        button.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
}
