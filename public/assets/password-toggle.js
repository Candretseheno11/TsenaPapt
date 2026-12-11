document.querySelectorAll('.password-toggle[aria-controls]').forEach((button) => {
	button.addEventListener('click', () => {
		const inputId = button.getAttribute('aria-controls');
		const input = inputId ? document.getElementById(inputId) : null;
		const eyeIcon = button.querySelector('.icon-eye');
		const eyeOffIcon = button.querySelector('.icon-eye-off');

		if (!(input instanceof HTMLInputElement) || !eyeIcon || !eyeOffIcon) {
			throw new Error('Le bouton d’affichage doit être associé à un champ mot de passe et ses icônes.');
		}

		const showPassword = input.type === 'password';
		input.type = showPassword ? 'text' : 'password';
		button.setAttribute('aria-pressed', String(showPassword));
		button.setAttribute(
			'aria-label',
			showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
		);
		eyeIcon.hidden = showPassword;
		eyeOffIcon.hidden = !showPassword;
	});
});
