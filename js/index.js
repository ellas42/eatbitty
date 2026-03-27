
document.addEventListener('DOMContentLoaded', () => {

  const navbar = document.getElementById('navbar');
  window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 60);
  });

  const burger      = document.getElementById('burger');
  const mobileMenu  = document.getElementById('mobileMenu');
  const mobileLinks = document.querySelectorAll('.mobile-link');

  burger.addEventListener('click', () => {
    mobileMenu.classList.toggle('open');
    document.body.style.overflow = mobileMenu.classList.contains('open') ? 'hidden' : '';
  });
  mobileLinks.forEach(link => {
    link.addEventListener('click', () => {
      mobileMenu.classList.remove('open');
      document.body.style.overflow = '';
    });
  });

  const reveals = document.querySelectorAll(
    '.about__container, .menu-card, .order__info, .order__form-wrap, .stat, .footer__inner'
  );
  reveals.forEach(el => el.classList.add('reveal'));

  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  reveals.forEach(el => revealObserver.observe(el));

  let cart = {}; // { itemName: { price, qty } }

  const cartList  = document.getElementById('cartList');
  const cartCount = document.getElementById('cartCount');
  const cartTotal = document.getElementById('cartTotal');
  const totalPrice = document.getElementById('totalPrice');

  function renderCart() {
    const items = Object.entries(cart);
    const count = items.reduce((sum, [, v]) => sum + v.qty, 0);
    const total = items.reduce((sum, [, v]) => sum + v.price * v.qty, 0);

    cartCount.textContent = `(${count} item${count !== 1 ? 's' : ''})`;
    cartList.innerHTML = '';

    if (items.length === 0) {
      cartList.innerHTML = '<li class="cart__empty">No items yet — add from the menu above!</li>';
      cartTotal.style.display = 'none';
    } else {
      items.forEach(([name, { price, qty }]) => {
        const li = document.createElement('li');
        li.className = 'cart__item';
        li.innerHTML = `
          <span class="cart__item-name">${name}</span>
          <span class="cart__item-qty">
            <button data-action="dec" data-name="${name}" aria-label="Decrease">−</button>
            <span>${qty}</span>
            <button data-action="inc" data-name="${name}" aria-label="Increase">+</button>
          </span>
          <span class="cart__item-price">Rp${(price * qty).toFixed(0)}</span>
        `;
        cartList.appendChild(li);
      });
      cartTotal.style.display = 'block';
      totalPrice.textContent = `Rp${total.toFixed(0)}`;
    }

    document.getElementById('cartData').value = JSON.stringify(
      items.map(([name, { price, qty }]) => ({ name, price, qty }))
    );
  }

  cartList.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;
    const name   = btn.dataset.name;
    const action = btn.dataset.action;
    if (!cart[name]) return;
    if (action === 'inc') {
      cart[name].qty++;
    } else {
      cart[name].qty--;
      if (cart[name].qty <= 0) delete cart[name];
    }
    renderCart();
  });

  document.querySelectorAll('.add-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const name  = btn.dataset.name;
      const price = parseFloat(btn.dataset.price);
      if (cart[name]) {
        cart[name].qty++;
      } else {
        cart[name] = { price, qty: 1 };
      }
      renderCart();

      btn.textContent = 'Added!';
      btn.classList.add('added');
      setTimeout(() => {
        btn.textContent = '+ Add';
        btn.classList.remove('added');
      }, 1500);
    });
  });

  renderCart();


  //form 

  const deliverySelect = document.getElementById('delivery');
  const addressGroup   = document.getElementById('addressGroup');

  deliverySelect.addEventListener('change', () => {
    const show = deliverySelect.value === 'delivery';
    addressGroup.style.display = show ? 'flex' : 'none';
    document.getElementById('address').required = show;
  });

  const dateInput = document.getElementById('date');
  const tomorrow  = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  dateInput.min = tomorrow.toISOString().split('T')[0];

  function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    const error = document.getElementById(fieldId + 'Error');
    field.classList.add('invalid');
    if (error) error.textContent = message;
  }
  function clearError(fieldId) {
    const field = document.getElementById(fieldId);
    const error = document.getElementById(fieldId + 'Error');
    field.classList.remove('invalid');
    if (error) error.textContent = '';
  }
  function validateEmail(val) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim());
  }
  function validatePhone(val) {
    return /^[+\d\s\-().]{7,20}$/.test(val.trim());
  }

  ['fname','lname','email','phone','delivery','address','date'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', () => clearError(id));
  });

  function validateForm() {
    let valid = true;

    ///////////////////////////////////////////////////
    //EITHER USE THIS OR THAT 
    ///////////////////////////////////////////////////

    //const formData = [
      //{ fname : document.getElementById('fname').value.trim() },
      //{ lname : document.getElementById('lname').value.trim() },
      //{ email : document.getElementById('email').value.trim() },
      //{ phone : document.getElementById('phone').value.trim() },
      //{ delivery : document.getElementById('delivery').value },
      //{ date : document.getElementById('date').value.trim() }
    //];
    //if (!formData) {
      //alert("Please fill the form before submitting your order.");
      //return false;
    //}
    //else {
      //return valid;
    //}

    const fname = document.getElementById('fname').value.trim();
    if (!fname) { showError('fname', 'First name is required.'); valid = false; }

    const lname = document.getElementById('lname').value.trim();
    if (!lname) { showError('lname', 'Last name is required.'); valid = false; }

    const email = document.getElementById('email').value.trim();
    if (!email) { showError('email', 'Email is required.'); valid = false; }
    else if (!validateEmail(email)) { showError('email', 'Please enter a valid email.'); valid = false; }

    const phone = document.getElementById('phone').value.trim();
    if (!phone) { showError('phone', 'Phone number is required.'); valid = false; }
    else if (!validatePhone(phone)) { showError('phone', 'Please enter a valid phone number.'); valid = false; }

    const delivery = document.getElementById('delivery').value;
    if (!delivery) { showError('delivery', 'Please select a fulfillment option.'); valid = false; }

    if (delivery === 'delivery') {
      const address = document.getElementById('address').value.trim();
      if (!address) { showError('address', 'Delivery address is required.'); valid = false; }
    }

    const date = document.getElementById('date').value;
    if (!date) { showError('date', 'Please select a desired date.'); valid = false; }

    if (Object.keys(cart).length === 0) {
      alert('Please add at least one item to your cart before ordering!');
      document.getElementById('menu').scrollIntoView({ behavior: 'smooth' });
      valid = false;
    }

    return valid;
  }

  const orderForm   = document.getElementById('orderForm');
  const submitBtn   = document.getElementById('submitBtn');
  const btnText     = submitBtn.querySelector('.btn-text');
  const btnLoader   = submitBtn.querySelector('.btn-loader');
  const formSuccess = document.getElementById('formSuccess');

  orderForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm()) return;

    btnText.style.display = 'none';
    btnLoader.style.display = 'inline';
    submitBtn.disabled = true;

    const formData = new FormData(orderForm);

    try {
      const response = await fetch('../php/order.php', {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.success) {
        orderForm.style.display = 'none';
        formSuccess.style.display = 'block';
        cart = {};
        renderCart();
      } else {
        alert((result.message || 'Something went wrong. Please try again.'));
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
        submitBtn.disabled = false;
      }
    } catch (err) {
      console.error('Submit error:', err);
      alert('Could not send your order. Please check your connection and try again.');
      btnText.style.display = 'inline';
      btnLoader.style.display = 'none';
      submitBtn.disabled = false;
    }
  });

});