document.querySelector('.menu-toggle')?.addEventListener('click',function(){const expanded=this.getAttribute('aria-expanded')==='true';this.setAttribute('aria-expanded',String(!expanded));document.getElementById('main-nav').classList.toggle('open',!expanded);});
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault();}));
// Booking uses GET to refresh real availability and POST only to save a selected slot.
document.querySelectorAll('[data-refresh-booking]').forEach(element=>element.addEventListener('change',()=>{const form=element.form;form.querySelector('[name="time"]')?.removeAttribute('required');form.submit();}));
