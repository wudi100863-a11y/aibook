import { createApp } from 'vue';
import {
    Bot,
    BookOpen,
    ChevronRight,
    Check,
    FileDown,
    KeyRound,
    Layers3,
    ListChecks,
    LayoutDashboard,
    LogOut,
    Plus,
    Search,
    Send,
    ShieldCheck,
    Sparkles,
    X,
} from 'lucide-vue-next';
import App from './components/App.vue';

createApp(App)
    .component('Bot', Bot)
    .component('BookOpen', BookOpen)
    .component('ChevronRight', ChevronRight)
    .component('Check', Check)
    .component('FileDown', FileDown)
    .component('KeyRound', KeyRound)
    .component('Layers3', Layers3)
    .component('ListChecks', ListChecks)
    .component('LayoutDashboard', LayoutDashboard)
    .component('LogOut', LogOut)
    .component('Plus', Plus)
    .component('Search', Search)
    .component('Send', Send)
    .component('ShieldCheck', ShieldCheck)
    .component('Sparkles', Sparkles)
    .component('X', X)
    .mount('#app');
