function addSubmitHandler(formId) {
    document.getElementById(formId).addEventListener('submit', function (e) {
        e.preventDefault();

        let formData = new FormData(this);
        fetch(this.action, {
            body: formData,
            method: this.method
        }).then(r => r.json()).then(data => {
            if (data.status === 'success') {
                alert('Данные успешно отправлены');

                this.reset();
            } else {
                alert('Ошибка при отправке формы');
            }
        });
    });
}