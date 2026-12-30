(function (wcBlocksCheckout, wpPlugins, wpElement, wpI18n, yeemenuData) {
    const { registerPlugin } = wpPlugins;
    const { ExperimentalDiscountsMeta } = wcBlocksCheckout;
    const { createElement, useState, useEffect } = wpElement;
    const { useDispatch } = window.wp?.data || {};
    const { __ } = wpI18n;
    if (!ExperimentalDiscountsMeta) {

        return;
    }
    const YeeMenuDiscountFill = () => {
        const labels = yeemenuData?.labels || {};
        const settings = yeemenuData?.settings || {};
        const slotsData = yeemenuData?.slots || {};
        const branchesData = yeemenuData?.branches || {};
        const [isEditing, setIsEditing] = useState(false);
        const [isSaving, setIsSaving] = useState(false);
        // State variables for form.
        // The order is saved from the server session, so the session comes first; what the browser remembers
        // (localStorage) is only a fallback, and is sent to the server below when the two differ.
        const enabledServices = [];
        if (settings.enable_delivery) enabledServices.push('delivery');
        if (settings.enable_takeaway) enabledServices.push('takeaway');
        if (settings.enable_dinein) enabledServices.push('dine_in');
        const validService = (value) => (enabledServices.indexOf(value) !== -1 ? value : '');
        const validSlot = (value) => (value && slotsData && Object.prototype.hasOwnProperty.call(slotsData, value) ? value : '');
        const [serviceType, setServiceType] = useState(validService(yeemenuData?.service_type || localStorage.getItem('yeemenu_service_type') || ''));
        const [branch, setBranch] = useState(yeemenuData?.branch_id || localStorage.getItem('yeemenu_branch') || '');
        // A time slot that is not offered any more (it has passed) is dropped: the customer picks a new one.
        const [slot, setSlot] = useState(validSlot(yeemenuData?.slot || localStorage.getItem('yeemenu_preorder_slot') || ''));
        const [guestCount, setGuestCount] = useState(yeemenuData?.guest_count || localStorage.getItem('yeemenu_guest_count') || '1');
        // Validation error state for UI display
        const [formError, setFormError] = useState(null);
        // Validation Dispatchers
        const setValidationErrors = useDispatch ? useDispatch('wc/store/validation')?.setValidationErrors : null;
        const clearValidationError = useDispatch ? useDispatch('wc/store/validation')?.clearValidationError : null;
        // Perform Validation whenever these fields change
        useEffect(() => {
            let errorMsg = null;
            if (!serviceType) {
                errorMsg = labels.error_service || 'Please select a service type.';
            } else if ((serviceType === 'takeaway' || serviceType === 'dine_in') && !branch) {
                errorMsg = labels.error_location || 'Please choose a Store Location.';
            } else if (slotsData && Object.keys(slotsData).length > 0 && !slot) {
                errorMsg = labels.error_time || 'Please select a Preferred Time Slot.';
            }
            setFormError(errorMsg);
            if (!setValidationErrors || !clearValidationError) return;
            if (errorMsg) {
                setValidationErrors({
                    'yeemenu-checkout-error': {
                        message: errorMsg,
                        hidden: false
                    }
                });
            } else {
                clearValidationError('yeemenu-checkout-error');
            }
        }, [serviceType, branch, slot, slotsData, setValidationErrors, clearValidationError, labels]);
        useEffect(() => {
            if (!serviceType || formError) {
                setIsEditing(true);
            }
        }, [serviceType, formError]);
        // The panel shows a complete choice that the server does not have yet (it came from localStorage):
        // send it once, so that the order is saved with what the customer sees.
        useEffect(() => {
            const serverHas = (yeemenuData?.service_type || '') === serviceType
                && (serviceType === 'delivery' || (yeemenuData?.branch_id || '') === branch)
                && (yeemenuData?.slot || '') === slot;
            if (serviceType && !serverHas) {
                syncToServer(false);
            }
            // eslint-disable-next-line react-hooks/exhaustive-deps
        }, []);
        if (!serviceType && !isEditing) return null;
        const handleSave = () => {
            if (formError) return; // Prevent saving if there's an error
            syncToServer(true);
        };
        const syncToServer = (fromButton) => {
            if (fromButton) setIsSaving(true);
            // Save to localStorage
            localStorage.setItem('yeemenu_service_type', serviceType);
            if (serviceType === 'takeaway' || serviceType === 'dine_in') {
                localStorage.setItem('yeemenu_branch', branch);
            } else {
                localStorage.removeItem('yeemenu_branch');
            }
            if (slot) {
                localStorage.setItem('yeemenu_preorder_slot', slot);
            } else {
                localStorage.removeItem('yeemenu_preorder_slot');
            }
            if (serviceType === 'dine_in' && guestCount) {
                localStorage.setItem('yeemenu_guest_count', guestCount);
            } else {
                localStorage.removeItem('yeemenu_guest_count');
            }
            // Sync with backend using fetch
            const formData = new URLSearchParams();
            formData.append('action', 'yeemenu_sync_session');
            formData.append('nonce', yeemenuData.nonce);
            formData.append('service_type', serviceType);
            formData.append('branch', serviceType === 'delivery' ? '' : branch);
            formData.append('slot', slot);
            formData.append('guest_count', serviceType === 'dine_in' ? guestCount : '');
            fetch(yeemenuData.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData.toString()
            })
                .then(response => response.json())
                .then(data => {
                    if (!fromButton) return;
                    setIsSaving(false);
                    setIsEditing(false);
                    // Trigger WooCommerce Block cart checkout update
                    const wpData = window.wp?.data;
                    if (wpData) {
                        const { dispatch } = wpData;
                        if (dispatch('wc/store/checkout')) {
                            // Dispatch generic update to refresh totals and block state by invalidating cart
                            if (dispatch('wc/store/cart') && dispatch('wc/store/cart').invalidateResolution) {
                                dispatch('wc/store/cart').invalidateResolution('getCartData');
                            }
                        }
                    }
                    // Fallback triggering standard custom event
                    if (window.jQuery) {
                        window.jQuery(document.body).trigger('update_checkout');
                    }
                })
                .catch(error => {
                    if (!fromButton) return;
                    setIsSaving(false);
                    setIsEditing(false);
                });
        };
        const renderSummaryRow = (label, value) => {
            if (!value) return null;
            return createElement(
                'div',
                { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '14px' } },
                createElement('span', { style: { color: '#64748b' } }, label),
                createElement('strong', { style: { color: '#1e293b', textAlign: 'right', display: 'flex', flexDirection: 'column' } }, value)
            );
        };
        const serviceLabel = () => {
            return labels[serviceType] || serviceType;
        };
        const getBranchName = (bId) => {
            if (bId === 'main_branch') return labels.main_branch || 'Main Branch';
            const num = bId.replace('branch_', '');
            return branchesData[num]?.name || bId;
        };
        const getSlotLabel = (s) => {
            return slotsData[s] || s;
        };
        const branchSelectOptions = () => {
            const options = [createElement('option', { value: '', key: 'empty' }, labels.choose_store || '-- Choose a store --')];
            let hasEnabled = false;
            let enabledBranches = {};
            Object.keys(branchesData).forEach(idx => {
                if (branchesData[idx].enabled === 'yes') {
                    hasEnabled = true;
                    enabledBranches['branch_' + idx] = branchesData[idx];
                }
            });
            if (!hasEnabled) {
                enabledBranches['main_branch'] = { name: labels.main_branch || 'Main Branch' };
            }
            Object.keys(enabledBranches).forEach(key => {
                options.push(createElement('option', { value: key, key: key }, enabledBranches[key].name));
            });
            return options;
        };
        const slotOptions = () => {
            const options = [createElement('option', { value: '', key: 'empty' }, labels.choose_slot || '-- Select a time slot --')];
            if (slotsData) {
                Object.keys(slotsData).forEach(key => {
                    options.push(createElement('option', { value: key, key: key }, slotsData[key]));
                });
            }
            return options;
        };
        if (isEditing) {
            return createElement(
                ExperimentalDiscountsMeta,
                null,
                createElement(
                    'div',
                    {
                        className: 'wc-block-components-totals-wrapper yeemenu-checkout-block yeemenu-checkout-edit-mode',
                        style: {
                            marginTop: '16px',
                            padding: '20px',
                            backgroundColor: '#ffffff',
                            border: '1px solid #e2e8f0',
                            borderTop: '4px solid #d63638',
                            borderRadius: '8px',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '16px',
                            boxShadow: '0 4px 10px rgba(0,0,0,0.05)'
                        }
                    },
                    // Header
                    createElement(
                        'div',
                        { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid #f1f5f9', paddingBottom: '12px' } },
                        createElement(
                            'div',
                            { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
                            createElement('span', { className: 'material-icons-outlined', style: { color: '#d63638', fontSize: '20px' } }, 'info'),
                            createElement('strong', { style: { color: '#1d2327', fontSize: '15px' } }, labels.complete || 'Complete Your Order Details')
                        )
                    ),
                    // Form Fields
                    // Service Type
                    createElement(
                        'div',
                        { style: { display: 'flex', flexDirection: 'column', gap: '4px' } },
                        createElement('label', { style: { fontSize: '13px', fontWeight: '600', color: '#1d2327' } }, labels.service || 'Service Type'),
                        createElement(
                            'select',
                            {
                                value: serviceType,
                                onChange: (e) => setServiceType(e.target.value),
                                style: { width: '100%', padding: '8px', borderRadius: '4px', border: '1px solid #8c8f94', fontSize: '14px', background: '#fff', color: '#1d2327' }
                            },
                            createElement('option', { value: '' }, labels.choose_service || '-- Choose a service type --'),
                            settings.enable_delivery ? createElement('option', { value: 'delivery' }, labels.delivery || 'Delivery') : null,
                            settings.enable_takeaway ? createElement('option', { value: 'takeaway' }, labels.takeaway || 'Takeaway') : null,
                            settings.enable_dinein ? createElement('option', { value: 'dine_in' }, labels.dine_in || 'Dine-In') : null
                        )
                    ),
                    // Branch conditional
                    (serviceType === 'takeaway' || serviceType === 'dine_in') && createElement(
                        'div',
                        { style: { display: 'flex', flexDirection: 'column', gap: '4px' } },
                        createElement('label', { style: { fontSize: '13px', fontWeight: '600', color: '#1d2327' } }, labels.location || 'Store Location'),
                        createElement(
                            'select',
                            {
                                value: branch,
                                onChange: (e) => setBranch(e.target.value),
                                style: { width: '100%', padding: '8px', borderRadius: '4px', border: '1px solid #8c8f94', fontSize: '14px', background: '#fff', color: '#1d2327' }
                            },
                            branchSelectOptions()
                        )
                    ),
                    // Slot
                    (slotsData && Object.keys(slotsData).length > 0) && createElement(
                        'div',
                        { style: { display: 'flex', flexDirection: 'column', gap: '4px' } },
                        createElement('label', { style: { fontSize: '13px', fontWeight: '600', color: '#1d2327' } }, labels.time || 'Preferred Time Slot'),
                        createElement(
                            'select',
                            {
                                value: slot,
                                onChange: (e) => setSlot(e.target.value),
                                style: { width: '100%', padding: '8px', borderRadius: '4px', border: '1px solid #8c8f94', fontSize: '14px', background: '#fff', color: '#1d2327' }
                            },
                            slotOptions()
                        )
                    ),
                    // Guest array
                    (serviceType === 'dine_in' && settings.dinein_guest_count) && createElement(
                        'div',
                        { style: { display: 'flex', flexDirection: 'column', gap: '4px' } },
                        createElement('label', { style: { fontSize: '13px', fontWeight: '600', color: '#1d2327' } }, labels.guests || 'Number of Guests'),
                        createElement(
                            'input',
                            {
                                type: 'number',
                                min: '1', max: '20',
                                value: guestCount,
                                onChange: (e) => setGuestCount(e.target.value),
                                style: { width: '100%', padding: '8px', borderRadius: '4px', border: '1px solid #8c8f94', fontSize: '14px', background: '#fff', color: '#1d2327' }
                            }
                        )
                    ),
                    // Actions & Validation Error
                    createElement(
                        'div',
                        { style: { display: 'flex', flexDirection: 'column', gap: '12px', marginTop: '8px' } },
                        formError && createElement(
                            'div',
                            { style: { padding: '10px 14px', background: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', color: '#dc2626', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '8px' } },
                            createElement('span', { className: 'material-icons-outlined', style: { fontSize: '16px' } }, 'error_outline'),
                            formError
                        ),
                        createElement(
                            'div',
                            { style: { display: 'flex', justifyContent: 'flex-end', gap: '10px' } },
                            serviceType && createElement(
                                'button',
                                {
                                    type: 'button',
                                    onClick: () => setIsEditing(false),
                                    disabled: isSaving,
                                    style: { padding: '8px 16px', background: 'transparent', border: '1px solid ' + settings.main_color, color: settings.main_color, borderRadius: '4px', cursor: 'pointer', fontSize: '14px', fontWeight: '500' }
                                },
                                labels.cancel || 'Cancel'
                            ),
                            createElement(
                                'button',
                                {
                                    type: 'button',
                                    onClick: handleSave,
                                    disabled: isSaving || !!formError,
                                    style: { padding: '8px 16px', background: (isSaving || !!formError) ? '#94a3b8' : settings.main_color, border: 'none', color: '#fff', borderRadius: '4px', cursor: (isSaving || !!formError) ? 'not-allowed' : 'pointer', fontSize: '14px', fontWeight: '500', transition: 'background 0.2s' }
                                },
                                isSaving ? (labels.saving || 'Saving...') : (labels.save || 'Save Details')
                            )
                        )
                    )
                )
            );
        }
        // Summary View
        return createElement(
            ExperimentalDiscountsMeta,
            null,
            createElement(
                'div',
                {
                    className: 'wc-block-components-totals-wrapper yeemenu-checkout-block',
                    style: {
                        marginTop: '16px',
                        padding: '16px',
                        backgroundColor: '#ffffff',
                        border: '1px solid #e2e8f0',
                        borderTop: '4px solid ' + settings.main_color,
                        borderRadius: '8px',
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '12px',
                        boxShadow: '0 1px 3px 0 rgba(0, 0, 0, 0.05)'
                    }
                },
                // Header row with title and Edit button
                createElement(
                    'div',
                    { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid #f1f5f9', paddingBottom: '12px' } },
                    createElement(
                        'div',
                        { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
                        createElement('span', { className: 'material-icons-outlined', style: { color: settings.main_color, fontSize: '20px' } }, 'check_circle'),
                        createElement('strong', { style: { color: '#1d2327', fontSize: '15px' } }, labels.title || 'Your Order Preferences')
                    ),
                    createElement(
                        'button',
                        {
                            type: 'button',
                            onClick: () => setIsEditing(true),
                            className: 'components-button is-link',
                            style: { fontSize: '13px', background: 'none', border: 'none', color: settings.main_color, cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '4px' }
                        },
                        createElement('span', { className: 'material-icons-outlined', style: { fontSize: '14px' } }, 'edit'),
                        labels.edit || 'Edit Choice'
                    )
                ),
                // Details Grid
                renderSummaryRow(labels.service || 'Service Type', serviceLabel()),
                (serviceType === 'takeaway' || serviceType === 'dine_in') && branch && renderSummaryRow(labels.location || 'Location', getBranchName(branch)),
                slot && Object.keys(slotsData || {}).length > 0 && renderSummaryRow(labels.time || 'Preferred Time', getSlotLabel(slot)),
                (serviceType === 'dine_in' && settings.dinein_guest_count && guestCount) && renderSummaryRow(labels.guests || 'Guests', guestCount)
            )
        );
    };
    registerPlugin('yeemenu-discount-fill', {
        render: YeeMenuDiscountFill,
        scope: 'woocommerce-checkout',
    });
})(
    window.wc.blocksCheckout,
    window.wp.plugins,
    window.wp.element,
    window.wp.i18n,
    window.yeemenuBlockData
);