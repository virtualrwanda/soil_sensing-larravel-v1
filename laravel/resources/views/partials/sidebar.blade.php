<a class="skip-link" href="#overview">Skip to dashboard</a>
<button class="nav-overlay" type="button" aria-label="Close navigation" tabindex="-1" hidden></button>
<aside class="sidebar" id="sidebar" aria-label="Workspace navigation">
 <div class="sidebar-brand"><a href="{{ url('/dashboard') }}">SoilScan<span>.</span></a><button class="nav-close" type="button" aria-label="Close navigation">&times;</button></div>
 <p class="sidebar-caption">A little closer to your land</p>
 <nav aria-label="Main navigation">
 @foreach(['overview'=>['01','Your overview'],'devices'=>['11','Device setup'],'datasets'=>['10','Datasets'],'reports'=>['09','Reports'],'map'=>['08','Farm map'],'weather'=>['07','Weather'],'sensors'=>['02','Soil & sensors'],'crops'=>['03','Your crops'],'fertilizer'=>['04','Fertilizer'],'insights'=>['05','Helpful insights'],'farms'=>['06','Farms & records']] as $anchor=>[$icon,$label])
 <a href="{{ $anchor === 'overview' ? url('dashboard') : url('dashboard/'.$anchor) }}" class="side-link {{ $anchor===$page?'is-active':'' }}" @if($anchor===$page) aria-current="location" @endif><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
 @endforeach
 <a href="{{ url('dashboard/account') }}" class="side-link {{ $page==='account'?'is-active':'' }}"><span>12</span>My account</a>
 @if(auth()->user()->is_admin)<a href="{{ url('dashboard/users') }}" class="side-link {{ $page==='users'?'is-active':'' }}"><span>13</span>User accounts</a>@endif
 </nav>
 <div class="sidebar-season"><small>GROWING TOGETHER</small><b>Season {{ App\Support\RwandaSeason::forDate() }}</b><p>Keep your field notes up to date. Small details help tell the whole story.</p></div>
 <div class="sidebar-account"><div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</div><div><b>{{ auth()->user()->name }}</b><small>Your farm workspace</small></div></div>
 <form method="post" action="{{ url('logout') }}">@csrf<button class="sidebar-logout">Sign out</button></form>
</aside>
<header class="workspace-topbar"><button class="nav-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation"><span aria-hidden="true">&#9776;</span> Menu</button><span class="topbar-title">Your farm workspace</span><a class="topbar-action" href="{{ url('dashboard/farms') }}">+ Add a field note</a></header>


