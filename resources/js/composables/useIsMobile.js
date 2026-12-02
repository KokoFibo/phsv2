import { onBeforeUnmount, onMounted, ref } from 'vue';

export function useIsMobile(query = '(max-width: 767px)') {
    const mobile = ref(typeof window !== 'undefined' && window.matchMedia(query).matches);
    let mq;
    const handler = (e) => (mobile.value = e.matches);
    onMounted(() => {
        mq = window.matchMedia(query);
        mobile.value = mq.matches;
        mq.addEventListener('change', handler);
    });
    onBeforeUnmount(() => mq?.removeEventListener('change', handler));
    return mobile;
}
