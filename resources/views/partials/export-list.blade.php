{{--
    Shared x-data of the export controls, which work under their list as well as
    in the share modal, outside of it: the list is found by its id, once Livewire
    has started every component. Under the list a control is the fallback, shown
    when the modal does not offer the export or a fullscreen table covers the page.
    Without an id the control belongs to the list it stands in.
--}}
ready: false,
fullscreen: false,
offered: false,
init() {
    this.offered = document.getElementById(@js($item . '-' . $list)) !== null;
    this.$nextTick(() => this.ready = true);
},
get list() {
    return this.ready ? {!! $list === null ? '$wire' : 'window.Livewire.find(' . Illuminate\Support\Js::from($list) . ')' !!} : undefined;
},
get fallback() {
    return ! this.offered || this.fullscreen;
},
