@if ($logo = logo_url())<span class="logo has-img"><img src="{{ $logo }}" alt="Logo {{ setting('nama_koperasi') }}"></span>@else<span class="logo logo-mono">{{ inisial_koperasi() }}</span>@endif
