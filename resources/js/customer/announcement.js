(() => {
    const updateNewLabels = () => {
        document.querySelectorAll('[data-new-expires]').forEach((label) => {
            if (Date.now() >= Number(label.dataset.newExpires)) label.remove();
        });
    };
    updateNewLabels();
    window.setInterval(updateNewLabels, 30_000);
})();
