<div 
    class="group relative duration-300 p-1 h-fit w-auto cursor-pointer rounded-md overflow-hidden transition border-2 flex flex-col items-center justify-center bg-gray-50 dark:bg-gray-800"
    :class="isSelected(photo.image.id) ? 'border-amber-500 hover:border-gray-500/60' : 'border-transparent hover:border-amber-400/30'"
    x-on:click="selectPhoto(photo.image)"
>
    <div class="relative w-full h-32 overflow-hidden rounded-sm flex items-center justify-center">
        <img :src="photo.image.thumbnail_url" class="h-32 w-full object-cover" />
        <template x-if='isSelected(photo.image.id)'>
            <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 bg-gray-500 absolute rounded-md size-12 grid place-content-center text-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="size-5 text-inherit dark:text-inherit"><path d="m18.813,10c.309,0,.601-.143.79-.387s.255-.562.179-.861c-.311-1.217-.945-2.329-1.833-3.217l-3.485-3.485c-1.322-1.322-3.08-2.05-4.95-2.05h-4.515C2.243,0,0,2.243,0,5v14c0,2.757,2.243,5,5,5h3c.552,0,1-.448,1-1s-.448-1-1-1h-3c-1.654,0-3-1.346-3-3V5c0-1.654,1.346-3,3-3h4.515c.163,0,.325.008.485.023v4.977c0,1.654,1.346,3,3,3h5.813Zm-6.813-3V2.659c.379.218.732.488,1.05.806l3.485,3.485c.314.314.583.668.803,1.05h-4.338c-.551,0-1-.449-1-1Zm11.122,4.879c-1.134-1.134-3.11-1.134-4.243,0l-6.707,6.707c-.755.755-1.172,1.76-1.172,2.829v1.586c0,.552.448,1,1,1h1.586c1.069,0,2.073-.417,2.828-1.172l6.707-6.707c.567-.567.879-1.32.879-2.122s-.312-1.555-.878-2.121Zm-1.415,2.828l-6.708,6.707c-.377.378-.879.586-1.414.586h-.586v-.586c0-.534.208-1.036.586-1.414l6.708-6.707c.377-.378,1.036-.378,1.414,0,.189.188.293.439.293.707s-.104.518-.293.707Z"/></svg>
            </div>
        </template>
    </div>

    <div class="w-full mt-1 px-1 py-0.5 bg-black/5 dark:bg-white/5 rounded-sm truncate text-left">
        <span class="text-[11px] font-medium text-gray-700 dark:text-gray-300 block truncate" :title="photo.image.filename" x-text="photo.image.filename"></span>
    </div>
</div>