{{-- A Blade form's errors at its top (role=alert); each links to its field by id ($fields: error key => input id). --}}
@if ($errors->any())
    <div class="err-summary" role="alert">
        <p class="err-summary__title"><x-icon name="alert" />{{ __('store.errors_title') }}</p>
        <ul>
            @foreach ($fields as $key => $id)
                @error($key)<li><a href="#{{ $id }}" class="link">{{ $message }}</a></li>@enderror
            @endforeach
        </ul>
    </div>
@endif
