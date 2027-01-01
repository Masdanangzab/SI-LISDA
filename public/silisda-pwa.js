if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register(new URL('silisda-sw.js',document.currentScript.src)).catch(()=>{});
