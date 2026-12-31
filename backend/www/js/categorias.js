const form = document.getElementById('formCategoria');
const toast = document.getElementById('toast');

form.addEventListener('submit', async e => {
    e.preventDefault();
    const formData = new FormData(form);

    try {
        const res = await fetch('procesar_categoria.php', { method: 'POST', body: formData });
        const data = await res.json();

        toast.textContent = data.message;
        toast.style.backgroundColor = data.status === 'ok' ? '#4CAF50' : '#f44336';
        toast.style.visibility = 'visible';

        setTimeout(() => { toast.style.visibility = 'hidden'; }, 3000);

        if(data.status === 'ok') form.reset();

    } catch(err) {
        toast.textContent = 'Error de conexión';
        toast.style.backgroundColor = '#f44336';
        toast.style.visibility = 'visible';
        setTimeout(() => { toast.style.visibility = 'hidden'; }, 3000);
    }
});