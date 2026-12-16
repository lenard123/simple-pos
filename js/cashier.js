document.addEventListener('alpine:init', function () {

    Alpine.data('products', function(products) {
        let _this = this
        return {
            products,

            payment: 0,

            carts: [],

            init() {
                _this.$watch('carts', function() {
                    _this.$refs.change.innerText = '--'
                })
            },

            validate: function(e) {
                if (this.carts.length == 0) {
                    alert('Please add at least one product to the cart.');
                    e.preventDefault();
                    return;
                }

                for (let cart of this.carts) {
                    if (cart.quantity < 1 || cart.quantity > cart.product.quantity) {
                        alert(`Insufficient stock for ${cart.product.name}. Available: ${cart.product.quantity}`);
                        e.preventDefault();
                        return;
                    }
                }

                let change = this.calculateChange();

                if (change < 0) {
                    e.preventDefault();
                }
            },

            calculateChange: function()
            {
                let change = this.payment - this.totalPrice

                if (change < 0) {
                    alert('Not enough payment');
                } else {
                   _this.$refs.change.innerText = change +'php'
                }

                return change;
            },

            get totalPrice() {
                return this.carts.reduce((acm, cart) => {
                    return acm + (cart.quantity * cart.product.price)
                }, 0)
            },

            subtractQuantity: function(cart) {
                cart.quantity--
                if (cart.quantity < 1) {
                    this.carts = this.carts.filter(_cart => _cart.product.id != cart.product.id)
                }
            },

            addQuantity: function(cart){
                if (cart.quantity < cart.product.quantity) {
                    cart.quantity++
                } else {
                    alert(`Maximum available stock reached for ${cart.product.name} (${cart.product.quantity}).`)
                }
            },

            addToCart: function (id) {

                let product = products.find(product=>product.id == id)
                let cart = this.carts.find(cart => cart.product.id == id) 

                if (!product || product.quantity < 1) return alert('Out of stock');


                if (cart) {
                    if (cart.quantity < product.quantity) {
                        cart.quantity++
                    } else {
                        alert(`Maximum available stock reached for ${product.name} (${product.quantity}).`)
                    }
                } else {
                    this.carts.push({
                        product: products.find(product=>product.id == id),
                        quantity: 1
                    })
                }
            }
        }

    })

})
