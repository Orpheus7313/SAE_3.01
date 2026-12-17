// Gestion robuste des boutons d'action (Demander, Valider, Refuser)
(function(){
    function init() {
        try {
            function showZoneFor(button) {
                if (!button) return;
                const targetId = button.getAttribute('data-target');
                if (!targetId) return;
                const zone = document.getElementById(targetId);
                if (!zone) return;
                zone.style.display = 'block';
                button.style.display = 'none';
                const ta = zone.querySelector('textarea');
                if (ta) ta.focus();
            }

            // attach to all action buttons that open a zone
            const triggers = document.querySelectorAll('.btn-info, .btn-validate, .btn-refuse');
            console.log('[DemanderInfos] triggers found:', triggers.length);
            triggers.forEach(function(btn){
                btn.addEventListener('click', function(event){
                    event.preventDefault();
                    console.log('[DemanderInfos] trigger clicked:', btn.className, 'data-target=', btn.getAttribute('data-target'));
                    showZoneFor(btn);
                });
            });

            // cancel buttons inside zones should hide the zone and show the originating trigger again
            const cancels = document.querySelectorAll('.action-cancel');
            console.log('[DemanderInfos] cancels found:', cancels.length);
            cancels.forEach(function(cancel){
                cancel.addEventListener('click', function(event){
                    event.preventDefault();
                    // hide parent zone
                    const zone = cancel.closest('div[id^="zone"]');
                    if (zone) zone.style.display = 'none';
                    // If the cancel button provides a selector to show the trigger, use it
                    const showSelector = cancel.getAttribute('data-show');
                    if (showSelector) {
                        try {
                            const trigger = document.querySelector(showSelector);
                            if (trigger) trigger.style.display = '';
                        } catch (e) {
                            // ignore invalid selector
                        }
                    } else {
                        // fallback: show any hidden button within the same section
                        const section = cancel.closest('section');
                        if (section) {
                            const hiddenBtn = section.querySelector('.btn-action[style*="display: none"]');
                            if (hiddenBtn) hiddenBtn.style.display = '';
                        }
                    }
                });
            });
        } catch (err) {
            console.error('[DemanderInfos] initialization error:', err);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
