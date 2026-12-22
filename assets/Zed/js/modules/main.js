'use strict';

/**
 * @param {Array<{id: string, type: string}>} sections
 */
function initProtocolTypeToggle(sections) {
    var sel = document.getElementById('punchout_connection_form_protocolType');
    var pluginSel = document.getElementById('punchout_connection_form_processorPluginClass');
    var els = sections.map(function (s) {
        return {el: document.getElementById(s.id), type: s.type};
    }).filter(function (s) { return s.el; });

    function updatePluginFilter() {
        if (!pluginSel) return;

        var type = sel ? sel.value : '';
        var currentValue = pluginSel.value;
        var hasMatch = false;

        for (var i = 0; i < pluginSel.options.length; i++) {
            var opt = pluginSel.options[i];
            var optType = opt.getAttribute('data-protocol-type') || '';
            var visible = optType === '' || optType === type;
            opt.hidden = !visible;
            opt.disabled = !visible;
            if (visible && opt.value === currentValue) hasMatch = true;
        }

        if (!hasMatch) pluginSel.value = '';
    }

    function updateVisibility() {
        var val = sel ? sel.value : '';
        els.forEach(function (s) {
            s.el.style.display = (val === s.type) ? '' : 'none';
        });
        updatePluginFilter();
    }

    if (sel) {
        sel.addEventListener('change', updateVisibility);
        updateVisibility();
    }
}

var CHANNEL_STOREFRONT_API = '1';
var OCI_FORM_METHOD_GET = 'GET';
var OCI_FORM_METHOD_POST = 'POST';

function initChannelToggle() {
    var radios = document.querySelectorAll('input[name="punchout_connection_form[isApi]"]');
    var section = document.getElementById('frontend-start-url-section');
    var urlInput = document.getElementById('punchout_connection_form_frontendStartUrl');
    var urlLabel = document.querySelector('label[for="punchout_connection_form_frontendStartUrl"]');
    var formMethodSel = document.getElementById('punchout_connection_form_ociConfiguration_formMethod');
    if (!radios.length || !section || !urlInput) return;

    function isStorefrontApi() {
        var checked = document.querySelector('input[name="punchout_connection_form[isApi]"]:checked');
        return checked !== null && checked.value === CHANNEL_STOREFRONT_API;
    }

    function updateFormMethodChoices(isApi) {
        if (!formMethodSel) return;

        for (var i = 0; i < formMethodSel.options.length; i++) {
            var opt = formMethodSel.options[i];
            if (opt.value !== OCI_FORM_METHOD_GET) continue;
            opt.hidden = isApi;
            opt.disabled = isApi;
        }

        if (isApi && formMethodSel.value !== OCI_FORM_METHOD_POST) formMethodSel.value = OCI_FORM_METHOD_POST;
    }

    function updateVisibility() {
        var isApi = isStorefrontApi();
        section.style.display = isApi ? '' : 'none';
        urlInput.required = isApi;
        if (urlLabel) urlLabel.classList.toggle('required', isApi);
        updateFormMethodChoices(isApi);
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', updateVisibility);
    });
    updateVisibility();
}

function initMappingRows(containerId, addBtnId, rowClass, removeBtnClass, onRowAdded) {
    var container = document.getElementById(containerId);
    var addBtn = document.getElementById(addBtnId);
    if (!container || !addBtn) return;

    var index = container.querySelectorAll('.' + rowClass).length;

    addBtn.addEventListener('click', function () {
        var prototype = container.getAttribute('data-prototype');
        var html = prototype.replace(/__name__/g, index);
        var div = document.createElement('div');
        div.className = rowClass + ' row';
        div.style.marginBottom = '4px';
        div.innerHTML = html;
        container.appendChild(div);
        if (onRowAdded) onRowAdded(div);
        index++;
    });

    container.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains(removeBtnClass)) {
            e.target.closest('.' + rowClass).remove();
        }
    });
}

module.exports = {initProtocolTypeToggle: initProtocolTypeToggle, initChannelToggle: initChannelToggle, initMappingRows: initMappingRows};
