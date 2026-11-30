{{--
    Champ image personnalisé : zone à cliquer ou à glisser, aperçu intégré.
    <x-ui.image-input label="Image" name="image" />
    <x-ui.image-input label="Image" name="image" :current="Storage::url($article->image)" hint="PNG ou JPG, 2 Mo max" />
    Soumet un <input type="file" name="…"> classique (multipart) : rien à changer côté serveur.
--}}
@props(['label' => null, 'name' => 'image', 'current' => null, 'hint' => 'PNG, JPG ou WebP', 'accept' => 'image/*', 'error' => null])

@php
    $err = $error ?? $errors->first($name);
    $id  = 'f-' . $name . '-' . \Illuminate\Support\Str::random(4);
@endphp

<div class="form-group" x-data="{
        current: @js($current),
        preview: @js($current),
        fileName: '',
        fileSize: '',
        drag: false,
        error: '',
        pick(file) {
            if (!file) return;
            if (!file.type.startsWith('image/')) { this.error = 'Le fichier doit être une image.'; return; }
            this.error = '';
            if (this._url) URL.revokeObjectURL(this._url);
            this._url = URL.createObjectURL(file);
            this.preview = this._url;
            this.fileName = file.name;
            this.fileSize = file.size > 1048576 ? (file.size / 1048576).toFixed(1) + ' Mo' : Math.ceil(file.size / 1024) + ' Ko';
        },
        onChange(e) { this.pick(e.target.files[0]); },
        onDrop(e) {
            this.drag = false;
            const file = e.dataTransfer.files[0];
            if (!file) return;
            const dt = new DataTransfer(); dt.items.add(file);
            this.$refs.file.files = dt.files;
            this.pick(file);
        },
        reset() {
            this.$refs.file.value = '';
            if (this._url) URL.revokeObjectURL(this._url);
            this.preview = this.current; this.fileName = ''; this.fileSize = ''; this.error = '';
        },
    }">
    @if($label)<label for="{{ $id }}">{{ $label }}</label>@endif

    <div class="dropzone" :class="{ 'is-dragover': drag, 'has-image': preview }"
         @dragover.prevent="drag = true" @dragleave.prevent="drag = false" @drop.prevent="onDrop($event)">

        <template x-if="preview">
            <img class="dropzone__img" :src="preview" alt="Aperçu de l'image">
        </template>

        <div class="dropzone__body">
            <template x-if="!preview">
                <div class="dropzone__empty">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span><strong>Cliquez</strong> ou glissez une image ici</span>
                    <small>{{ $hint }}</small>
                </div>
            </template>

            <template x-if="preview">
                <div class="dropzone__info">
                    <span class="dropzone__name" x-text="fileName || 'Image actuelle'"></span>
                    <small x-show="fileSize" x-text="fileSize"></small>
                </div>
            </template>

            <div class="dropzone__actions">
                <button type="button" class="btn btn--outline btn--sm" @click="$refs.file.click()">
                    <i class="fas fa-folder-open"></i> <span x-text="preview ? 'Changer' : 'Parcourir'"></span>
                </button>
                <button type="button" class="btn btn--ghost btn--sm" x-show="fileName" x-cloak @click="reset()">
                    <i class="fas fa-undo"></i> Annuler
                </button>
            </div>
        </div>

        <input type="file" id="{{ $id }}" name="{{ $name }}" accept="{{ $accept }}" x-ref="file" class="sr-only" @change="onChange($event)">
    </div>

    <p class="form-error" x-show="error" x-text="error" x-cloak></p>
    @if($err)<p class="form-error">{{ $err }}</p>@endif
</div>
