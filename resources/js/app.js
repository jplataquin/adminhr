import './bootstrap';
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
import './template';

import Alpine from 'alpinejs';

import {Template} from 'adarna';


window.Alpine = Alpine;

Alpine.start();


window.$ui = {};

window.$ui.showError = (reply) =>{

    let t = new Template();
    
    if(reply.status == -2){

        Swal.fire({
            icon: "warning",
            title: 'Validation Error',
            html: t.div({style:{
                textAlign:'left',
            }},()=>{
    
                if(reply.data){
                    for(let name in reply.data){
                        let msgs = reply.data[name];
                        
                        
                        t.label({style:{fontWeight:'bold'}},name);

                        t.div({style:{
                            paddingLeft:'1rem',
                            marginBottom:'1rem'
                        }},()=>{
                            t.ul(()=>{
                                
                                msgs.map(msg =>{
                                    t.li(msg);
                                });
        
                            });
                        });
        
                    }//for
                }//if
            }),
           
        });

        return false;
    }


    if(reply.status == 0){

        Swal.fire({
            icon: "error",
            title: 'Error',
            html: t.div({style:{
                textAlign:'left',
            }},()=>{
    
                t.p(reply.message);
            }),
           
        });

        return false;
    }
    
};

window.$ui.blockUI = ()=>{

}

window.$ui.unblockUI = () =>{
    
}



window.$ui.drawerModalBackground = document.querySelector('.drawer_modal_background');
window.$ui.drawerModal           = document.querySelector('.drawer_modal');
window.$ui.drawerModalBody       = document.querySelector('.drawer_modal_body');
window.$ui.drawerModalTitle      = document.querySelector('.drawer_modal_title');


/** Drawer Modal */
if(window.$ui.drawerModalBackground && window.$ui.drawerModal && window.$ui.drawerModalBody && window.$ui.drawerModalTitle ){

    window.$drawerModal = {
        isOpen: false,
        open:function(){
            window.$ui.drawerModalBackground.classList.add('drawer_modal_open');
            window.$ui.drawerModal.classList.add('drawer_modal_open');
            this.isOpen = true;
            return this;
        },
        close:function(){
            window.$ui.drawerModalBackground.classList.remove('drawer_modal_open');
            window.$ui.drawerModal.classList.remove('drawer_modal_open');
            this.isOpen = false;
            window.$ui.drawerModalBody.innerHTML = '';
            return this;
        },
        content:function(title,elem){
            window.$ui.drawerModalBody.innerHTML  = '';
            window.$ui.drawerModalTitle.innerHTML = title;
            window.$ui.drawerModalBody.appendChild(elem);
            return this;
        }
    };

    window.$ui.drawerModalBackground.onclick = ()=>{
        window.$drawerModal.close();
    }
}

function getIconClass(type) {
    switch (type) {
        case 'success':
            return 'bi-check-circle text-success';
        case 'warning':
            return 'bi-exclamation-triangle text-warning';
        case 'danger':
        case 'error':
            return 'bi-x-circle text-danger';
        case 'question':
            return 'bi-question-circle text-info';
        case 'info':
        default:
            return 'bi-info-circle text-primary';
    }
}

function ensureGlobalModal() {
    let modalEl = document.getElementById('global-modal-dialog');
    if (!modalEl) {
        modalEl = document.createElement('div');
        modalEl.className = 'modal fade';
        modalEl.id = 'global-modal-dialog';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-labelledby', 'globalModalTitle');
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.setAttribute('data-bs-backdrop', 'static');
        modalEl.setAttribute('data-bs-keyboard', 'true');
        modalEl.style.zIndex = '1070';
        modalEl.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom py-3">
                        <h5 class="modal-title h6 mb-0 d-flex align-items-center gap-2" id="globalModalTitle">
                            <i class="modal-icon bi bi-info-circle text-primary fs-5"></i>
                            <span class="modal-title-text">Notice</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body py-4">
                        <div class="modal-message text-break"></div>
                    </div>
                    <div class="modal-footer border-top py-2 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary btn-cancel" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary btn-confirm">OK</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modalEl);
    }
    return modalEl;
}

function showBootstrapModal({
    title = '',
    message = '',
    icon = 'info',
    showCancel = false,
    confirmText = 'OK',
    cancelText = 'Cancel',
    confirmBtnClass = 'btn-primary',
    cancelBtnClass = 'btn-secondary',
    isHtml = false
}) {
    return new Promise((resolve) => {
        const modalEl = ensureGlobalModal();
        const titleTextEl = modalEl.querySelector('.modal-title-text');
        const iconEl = modalEl.querySelector('.modal-icon');
        const messageEl = modalEl.querySelector('.modal-message');
        const cancelBtn = modalEl.querySelector('.btn-cancel');
        const confirmBtn = modalEl.querySelector('.btn-confirm');

        if (titleTextEl) titleTextEl.textContent = title;
        if (iconEl) iconEl.className = 'modal-icon bi fs-5 ' + getIconClass(icon);

        if (messageEl) {
            if (isHtml) {
                messageEl.innerHTML = message;
            } else {
                messageEl.textContent = message;
            }
        }

        if (cancelBtn) {
            cancelBtn.style.display = showCancel ? 'inline-block' : 'none';
            cancelBtn.textContent = cancelText;
            cancelBtn.className = `btn ${cancelBtnClass} btn-cancel`;
        }

        if (confirmBtn) {
            confirmBtn.textContent = confirmText;
            confirmBtn.className = `btn ${confirmBtnClass} btn-confirm`;
        }

        let isConfirmed = false;

        const onConfirmClick = () => {
            isConfirmed = true;
            modalInstance.hide();
        };

        confirmBtn.onclick = onConfirmClick;

        const onHidden = () => {
            modalEl.removeEventListener('hidden.bs.modal', onHidden);
            confirmBtn.onclick = null;

            if (document.querySelectorAll('.modal.show').length > 0) {
                document.body.classList.add('modal-open');
            }

            resolve(showCancel ? {
                isConfirmed: isConfirmed,
                isDenied: false,
                isDismissed: !isConfirmed,
                valueOf: () => isConfirmed
            } : true);
        };

        modalEl.addEventListener('hidden.bs.modal', onHidden);

        const onShown = () => {
            modalEl.removeEventListener('shown.bs.modal', onShown);
            modalEl.style.zIndex = '1070';
            const backdrops = document.querySelectorAll('.modal-backdrop');
            if (backdrops.length > 0) {
                backdrops[backdrops.length - 1].style.zIndex = '1065';
            }
            confirmBtn.focus();
        };

        modalEl.addEventListener('shown.bs.modal', onShown);

        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl, {
            backdrop: 'static',
            keyboard: true
        });

        modalInstance.show();
    });
}

window.$ui.alert = (message, optionsOrTitle = {}) => {
    const options = typeof optionsOrTitle === 'string'
        ? { title: optionsOrTitle }
        : (optionsOrTitle || {});

    return showBootstrapModal({
        title: options.title || 'Notice',
        message: String(message ?? ''),
        icon: options.icon || (options.type === 'error' ? 'error' : options.type === 'success' ? 'success' : 'info'),
        showCancel: false,
        confirmText: options.confirmText || options.btnText || 'OK',
        confirmBtnClass: options.confirmBtnClass || 'btn-primary',
        isHtml: options.isHtml || false
    });
};

window.$ui.confirm = (message, optionsOrTitle = {}) => {
    const options = typeof optionsOrTitle === 'string'
        ? { title: optionsOrTitle }
        : (optionsOrTitle || {});

    return showBootstrapModal({
        title: options.title || 'Are you sure?',
        message: String(message ?? ''),
        icon: options.icon || 'warning',
        showCancel: true,
        confirmText: options.confirmText || options.confirmButtonText || 'Yes',
        cancelText: options.cancelText || options.cancelButtonText || 'Cancel',
        confirmBtnClass: options.confirmBtnClass || options.confirmButtonClass || (options.danger ? 'btn-danger' : 'btn-primary'),
        cancelBtnClass: options.cancelBtnClass || options.cancelButtonClass || 'btn-secondary',
        isHtml: options.isHtml || false
    });
};

window.alert = (message, title) => {
    return window.$ui.alert(message, title);
};

window.confirm = (message, options) => {
    return window.$ui.confirm(message, options);
};

// Global form and button confirm interceptor
document.addEventListener('click', function(e) {
    const target = e.target.closest('[data-confirm], button[onclick*="confirm("], a[onclick*="confirm("]');
    if (!target) return;

    let confirmMsg = target.getAttribute('data-confirm');
    const onclickAttr = target.getAttribute('onclick');

    if (!confirmMsg && onclickAttr && onclickAttr.includes('confirm(')) {
        const match = onclickAttr.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
        if (match) {
            confirmMsg = match[2];
            target.removeAttribute('onclick');
            target.setAttribute('data-confirm', confirmMsg);
        }
    }

    if (confirmMsg) {
        e.preventDefault();
        e.stopPropagation();

        window.$ui.confirm(confirmMsg).then(result => {
            if (result.isConfirmed) {
                if (target.tagName === 'A' && target.href) {
                    window.location.href = target.href;
                } else if (target.type === 'submit') {
                    const form = target.closest('form');
                    if (form) {
                        form.__is_confirmed_by_modal = true;
                        if (target.name) {
                            const hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = target.name;
                            hidden.value = target.value;
                            form.appendChild(hidden);
                            form.requestSubmit ? form.requestSubmit(target) : form.submit();
                            hidden.remove();
                        } else {
                            form.requestSubmit ? form.requestSubmit(target) : form.submit();
                        }
                    }
                } else {
                    target.dispatchEvent(new CustomEvent('confirmed', { bubbles: true }));
                }
            }
        });
    }
}, true);

document.addEventListener('submit', function(e) {
    const form = e.target;
    if (!form || form.__is_confirmed_by_modal) return;

    let confirmMsg = form.getAttribute('data-confirm');
    const onsubmitAttr = form.getAttribute('onsubmit');

    if (!confirmMsg && onsubmitAttr && onsubmitAttr.includes('confirm(')) {
        const match = onsubmitAttr.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
        if (match) {
            confirmMsg = match[2];
            form.removeAttribute('onsubmit');
            form.setAttribute('data-confirm', confirmMsg);
        }
    }

    if (confirmMsg) {
        e.preventDefault();
        e.stopImmediatePropagation();

        const submitter = e.submitter;

        window.$ui.confirm(confirmMsg).then(result => {
            if (result.isConfirmed) {
                form.__is_confirmed_by_modal = true;
                if (submitter && submitter.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = submitter.name;
                    hidden.value = submitter.value;
                    form.appendChild(hidden);
                    form.requestSubmit ? form.requestSubmit(submitter) : form.submit();
                    hidden.remove();
                } else {
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            }
        });
    }
}, true);

window.$url = (url, eventOrTarget = null)=>{
    if (eventOrTarget && (eventOrTarget.ctrlKey || eventOrTarget.metaKey || eventOrTarget === '_blank')) {
        window.open(url, '_blank');
        return;
    }
    if (window.$ledgerNavigate && typeof url === 'string') {
        try {
            const parsed = new URL(url, window.location.origin);
            if (parsed.origin === window.location.origin && parsed.pathname.startsWith('/ledger') && !parsed.pathname.includes('/print')) {
                window.$ledgerNavigate(url);
                return;
            }
        } catch(e) {}
    }
    window.location.href = url;
}

window.$tab = (url,title = '')=>{

    const tab = window.open(url, '_blank').focus();

    if (tab && title) {
        // Add an event listener to ensure the title is set after the page loads
        tab.addEventListener('load', function() {
            tab.document.title = title;
        });
    } 
}

window.$reload = (url)=>{

    window.location.reload();
}


window.$back = (url)=>{

    history.back();
}

//Math

window.$roundUp = function(num,decimalPlaces = 0){
   
    if (num < 0)
        return -round(-num, decimalPlaces);
    var p = Math.pow(10, decimalPlaces);
    var n = num * p;
    var f = n - Math.floor(n);
    var e = Number.EPSILON * n;

    // Determine whether this fraction is a midpoint value.
    return (f >= .5 - e) ? Math.ceil(n) / p : Math.floor(n) / p;
}

window.$id = function(id,def = {},dom = document){

    let target = dom.getElementById(id);

    if(!target) return def;

    return target;
}

window.$numberFormat = function(val,fractionDigits){

    if(!fractionDigits){
        fractionDigits = 2;
    }

    return (new Intl.NumberFormat('en-US', {
        minimumFractionDigits: fractionDigits,
        maximumFractionDigits: fractionDigits
    })).format(val);
   
}

window.$pureNumber = function(val,fractionDigits = null){

    val = String(val).replace(/[^\d.-]/g,'');

    val = parseFloat(val);

    if( isNaN(val) ){
        val = 0.0;
    }
    
    if(fractionDigits != null){
        val = window.$roundUp(val,fractionDigits);
    }

    return val;
}

window.$pureDecimal = function(val,precision){

    val = window.$pureNumber(val,precision);

    val = val + '';

    let arr = val.split('.');

    if(typeof arr[1] == 'undefined'){
        
        val = val + '.';

        for(let i = 1; i <= precision; i++){
            val = val + '0';
        }

    }else{

        let limit = precision - arr[1].length; 

        for(let k = 1; k <= limit; k++){
            val = val + '0';
        }
    }

    return val;

}


window.$numbersOnlyInput = function(arr,options){

    if(!Array.isArray(arr)){
        arr = [arr];
    }

    let negativeFlag    = options.negative ?? false;
    let decimalPlaces   = options.precision ?? 0;

    arr.map(el => {

        el.addEventListener('keypress',(evt)=>{
            
            let charCode = (evt.which) ? evt.which : evt.keyCode;
            

             //do not allow negative sign at the start
            if(negativeFlag && charCode == 45){


                if (el.value.indexOf('-') === -1 && el.value == '') {        
                    return true;
                } else {
                    evt.preventDefault();
                    return false;
                }
            }


            //point
            if (charCode == 46) {
                

                //Check if the text already contains the . character
                if (el.value.indexOf('.') === -1 && decimalPlaces != 0) {
                    return true;
                } else {
                    evt.preventDefault();
                    return false;
                }

            }else if (charCode > 31 && (charCode < 48 || charCode > 57)){
                
                evt.preventDefault();
                return false;    
            }


             //if one is true then it's good
            if(decimalPlaces){
                
                if(el.value == '-') return true;
                
                let r = "^-?\\d+\\.\\d{0,"+(decimalPlaces)+"}$";
                
                
                let a = (new RegExp(r,'gi')).test(el.value);

                let b = /^-?\d+$/.test(el.value);
                let c = /^-?\d+\.$/.test(el.value);

                if(!a && !b && !c && el.value != ''){

                    evt.preventDefault();
                    return false;
                }
            }
            
            return true;

        }); //keypress


         el.addEventListener('keyup',(evt)=>{
            
            if(decimalPlaces){
                  
                let r = "^-?\\d+\\.\\d{0,"+(decimalPlaces)+"}$";
                let a = (new RegExp(r,'gi')).test(el.value);
                let b = /^-?\d+$/.test(el.value);


                if(!a && !b && el.value != ''){
                    el.value = el.value.slice(0, -1); 
                }
            }

         });


         el.addEventListener('blur',()=>{
            el.value = window.$pureNumber(el.value);
         });

         el.addEventListener('paste',(evt)=>{
            setTimeout(()=>{
                let val = window.$pureNumber(el.value);

                if(decimalPlaces){
                    let r = "^-?\\d+\\.\\d{0,"+(decimalPlaces)+"}$";
                    let a = (new RegExp(r,'gi')).test(val);
                    let b = /^-?\d+$/.test(val);
                    
                    if(!a && !b){
                        val = 0;
                    }
                }

                el.value = val;
            },0);
         });

    });
}



window.$isValidDate = function(dateString){

    // First check for the pattern
    let regex_date = /^\d{4}\-\d{2}\-\d{2}$/;

    if(!regex_date.test(dateString) ){
        return false;
    }

    // Parse the date parts to integers
    let parts   = dateString.split("-");
    let day     = parseInt(parts[2], 10);
    let month   = parseInt(parts[1], 10);
    let year    = parseInt(parts[0], 10);

    // Check the ranges of month and year
    if(year < 1000 || year > 3000 || month == 0 || month > 12)
    {
        return false;
    }

    var monthLength = [ 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 ];

    // Adjust for leap years
    if(year % 400 == 0 || (year % 100 != 0 && year % 4 == 0))
    {
        monthLength[1] = 29;
    }

    // Check the range of the day
    return day > 0 && day <= monthLength[month - 1];
}

window.$dateOnlyInput = function(arr){

    if(!Array.isArray(arr)){
        arr = [arr];
    }

    arr.map((elem)=>{

        elem.onkeyup = (e) =>{
            
            let val = elem.value;

            if(val.length == 7){

                val = val+'-01';
                
                if(!window.$isValidDate(val)){
                    
                    let arr_a = val.split('-');
    
                    elem.value = arr_a[0];
                }

            }else if(val.length >= 10){
                

                if(!window.$isValidDate(val)){
                    
                    let arr_b = val.split('-');

                    elem.value = arr_b[0]+'-'+arr_b[1];
                }
            }
        }

        elem.onkeydown = (e)=>{
            
            let val = elem.value;


            if(val == '' || e.keyCode == 8){
                return true;
            }

            if(val.length >= 10 || e.keyCode == 173){
                return false;
            }

            if(/^[0-9]{1,4}$/.test(val)){

                if(val.length == 4){
                    elem.value = val+'-';
                }
                
                return true;
            }


            if(/^[0-9]{4}-$/.test(val)){

                return true;
            }


            if(/^[0-9]{4}-[0-9]{1,2}$/.test(val)){

                if(val.length == 7){
                    elem.value = val+'-';
                }

                return true;
            }

            if(/^[0-9]{4}-[0-9]{2}-$/.test(val)){

                return true;
            }


            if(/^[0-9]{4}-[0-9]{2}-[0-9]{1,2}$/.test(val)){

                return true;
            }


            if(/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(val)){

                return true;
            }

            
            return false;
        }

        elem.onpaste = ()=>{

            setTimeout(()=>{
                
                if(!window.$isValidDate(elem.value)){
                    elem.value = '';
                }

            },0);
        }

        elem.onblur = ()=>{
            
            if(!window.$isValidDate(elem.value)){
                elem.value = '';
            }
        }
    });
};


window.$copyToClipboard = async function(textToCopy) {
    // Navigator clipboard api needs a secure context (https)
    return new Promise(async (resolve,reject)=>{

        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(textToCopy);
            resolve(true);

        } else {
            // Use the 'out of viewport hidden text area' trick
            const textArea = document.createElement("textarea");
            textArea.value = textToCopy;
                
            // Move textarea out of the viewport so it's not visible
            textArea.style.position = "none";
                
            document.body.prepend(textArea);
            textArea.select();

            try {
                document.execCommand('copy');
            } catch (error) {
                console.error(error);
                resolve(false);
            } finally {
                textArea.remove();
                resolve(true);
            }
        } 

    });
}

window.$attrChange = function(elem,attrName,callback){

    let val = elem.getAttribute(attrName);

    callback(val,null);

    let observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === "attributes" && mutation.attributeName == attrName){
                
                let newVal = mutation.target.getAttribute(attrName);
                callback(newVal,mutation.oldValue);
            }
        });
    });
    
    observer.observe(elem, {
        attributes: true
    });

    return observer;
}