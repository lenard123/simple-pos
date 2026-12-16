function addStock(id, returnTo = '') {
    let quantity = prompt('How many items do you want to add?');

    if (quantity == null) return;

    quantity = parseInt(quantity, 10);

    if (isNaN(quantity) || quantity <= 0) {
        alert('Invalid input. Please enter a positive whole number.');
        return;
    }

    let url = `api/product_controller.php?action=add_stock&id=${id}&quantity=${quantity}`;
    if (returnTo) {
        url += `&return_to=${encodeURIComponent(returnTo)}`;
    }

    window.location.href = url;
}
