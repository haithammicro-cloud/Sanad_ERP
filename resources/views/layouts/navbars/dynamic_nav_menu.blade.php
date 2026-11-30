{{-- 
    مكوّن التنقل الموحد لنظام سند المالي (Single Source of Truth)
    يستمد كافة الروابط والأقسام من config/navigation.php
    يدعم 3 أنماط عرض رئيسية:
    1. 'navbar_nav': قوائم Bootstrap القياسية (li.nav-item + li.nav-item.dropdown)
    2. 'dropdown_divs': أزرار علوية منفصلة مع قوائم منسدلة (div.dropdown) مثل ثيمات snow_cartoon و topbar_blocks
    3. 'sidebar': قائمة جانبية عمودية مجمعة بحسب الأقسام مثل executive_sidebar و cyber_compact
--}}
@php
    $rawMenuItems = config('navigation.menu', []);
    $user = auth()->user();

    // دالة التحقق من الصلاحية لعقدة القائمة
    $canAccessNode = function ($node) use ($user) {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        // فحص الدور الصريح (Role requirement)
        if (! empty($node['role']) && method_exists($user, 'hasRole')) {
            if (! $user->hasRole($node['role'])) {
                return false;
            }
        }

        // فحص الصلاحية الصريحة (Permission requirement)
        if (! empty($node['permission'])) {
            $perms = is_array($node['permission']) ? $node['permission'] : [$node['permission']];
            $hasAny = false;
            foreach ($perms as $perm) {
                if ($user->can($perm)) {
                    $hasAny = true;
                    break;
                }
            }
            if (! $hasAny) {
                return false;
            }
        }

        // فحص بوابات المسار التلقائية (default-denied لما يحمله route بـ can:)
        if (isset($node['route']) && \Illuminate\Support\Facades\Route::has($node['route'])) {
            try {
                $routeObj = app('router')->getRoutes()->getByName($node['route']);
                if ($routeObj) {
                    $middlewares = $routeObj->gatherMiddleware();
                    foreach ($middlewares as $mw) {
                        if (is_string($mw) && str_starts_with($mw, 'can:')) {
                            $ability = substr($mw, 4);
                            $ability = explode(',', $ability)[0];
                            if (! $user->can($ability)) {
                                return false;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        return true;
    };

    // دالة ترجمة المسمى وفق قاموس مصطلحات ومسميات النظام إن وُجد مفتاح برمجي
    $resolveTitle = function ($node) {
        if (! empty($node['term_key'])) {
            return system_term($node['term_key'], $node['title'] ?? '');
        }
        return $node['title'] ?? '';
    };

    // فلترة عناصر القائمة الرئيسية والأبناء
    $menuItems = [];
    foreach ($rawMenuItems as $item) {
        $item['title'] = $resolveTitle($item);
        if (! empty($item['children'])) {
            $filteredChildren = [];
            foreach ($item['children'] as $child) {
                if ($canAccessNode($child)) {
                    $child['title'] = $resolveTitle($child);
                    $filteredChildren[] = $child;
                }
            }
            if (! empty($filteredChildren) && $canAccessNode($item)) {
                $item['children'] = $filteredChildren;
                $menuItems[] = $item;
            }
        } else {
            if ($canAccessNode($item)) {
                $menuItems[] = $item;
            }
        }
    }

    $mode = $mode ?? 'navbar_nav';
    $btnClass = $btnClass ?? 'nav-link';
    $linkClass = $linkClass ?? 'nav-link';
    $sectionTitleClass = $sectionTitleClass ?? 'text-uppercase small fw-bold px-3 py-2 text-muted';
    $dropdownMenuClass = $dropdownMenuClass ?? 'dropdown-menu';
    $dropdownItemClass = $dropdownItemClass ?? 'dropdown-item';
    $usePods = $usePods ?? false;

    // خريطة كبسولات الألوان الكرتونية
    $podColors = [
        'dashboard' => 'pod-gold',
        'governance' => 'pod-royal',
        'members' => 'pod-emerald',
        'benefits' => 'pod-coral',
        'loans' => 'pod-teal',
        'accounting' => 'pod-purple',
        'reports' => 'pod-indigo',
        'settings' => 'pod-slate',
    ];
@endphp

@if($mode === 'dropdown_divs')
    {{-- نمط الأشرطة العلوية ذات الكتل والأزرار المنسدلة (div.dropdown) --}}
    @foreach($menuItems as $item)
        @php
            $key = $item['key'] ?? '';
            $podColor = $podColors[$key] ?? 'pod-slate';
            $isActive = false;
            if (!empty($item['active_pattern'])) {
                $patterns = is_array($item['active_pattern']) ? $item['active_pattern'] : [$item['active_pattern']];
                foreach ($patterns as $pattern) {
                    if (request()->is($pattern) || request()->routeIs($pattern)) {
                        $isActive = true;
                        break;
                    }
                }
            }
        @endphp

        @if(empty($item['children']))
            @if(isset($item['route']) && Route::has($item['route']))
                <a href="{{ route($item['route']) }}" 
                   class="{{ $btnClass }} {{ $isActive ? 'active' : '' }}">
                    @if($usePods)
                        <span class="cartoon-pod-sm {{ $podColor }}"><i class="{{ $item['icon'] ?? 'fas fa-link' }}"></i></span>
                    @elseif(!empty($item['icon']))
                        <i class="{{ $item['icon'] }}"></i>
                    @endif
                    <span>{{ $item['title'] }}</span>
                </a>
            @endif
        @else
            <div class="dropdown">
                <button class="{{ $btnClass }} dropdown-toggle {{ $isActive ? 'active' : '' }}" 
                        type="button" 
                        data-bs-toggle="dropdown" 
                        aria-expanded="false">
                    @if($usePods)
                        <span class="cartoon-pod-sm {{ $podColor }}"><i class="{{ $item['icon'] ?? 'fas fa-folder' }}"></i></span>
                    @elseif(!empty($item['icon']))
                        <i class="{{ $item['icon'] }}"></i>
                    @endif
                    <span>{{ $item['title'] }}</span>
                </button>
                <ul class="dropdown-menu {{ $dropdownMenuClass }}">
                    @foreach($item['children'] as $child)
                        @if(isset($child['route']) && Route::has($child['route']))
                            @php
                                $childActive = request()->routeIs($child['active_pattern'] ?? $child['route']);
                            @endphp
                            <li>
                                <a class="{{ $dropdownItemClass }} {{ $childActive ? 'active' : '' }}" 
                                   href="{{ route($child['route']) }}">
                                    @if($usePods && !empty($child['icon']))
                                        <span class="cartoon-pod-sm {{ $podColor }}"><i class="{{ $child['icon'] }}"></i></span>
                                    @elseif(!empty($child['icon']))
                                        <i class="{{ $child['icon'] }} me-1"></i>
                                    @endif
                                    <span>{{ $child['title'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    @endforeach

@elseif($mode === 'sidebar')
    {{-- نمط القوائم الجانبية المجمعة (Sidebar Grouped Layout) --}}
    @foreach($menuItems as $item)
        @if(empty($item['children']))
            @if(isset($item['route']) && Route::has($item['route']))
                @php
                    $isActive = request()->routeIs($item['active_pattern'] ?? $item['route']);
                @endphp
                <a href="{{ route($item['route']) }}" class="{{ $linkClass }} {{ $isActive ? 'active' : '' }}">
                    @if(!empty($item['icon']))
                        <i class="{{ $item['icon'] }}"></i>
                    @endif
                    <span>{{ $item['title'] }}</span>
                </a>
            @endif
        @else
            <div class="{{ $sectionTitleClass }}">{{ $item['title'] }}</div>
            @foreach($item['children'] as $child)
                @if(isset($child['route']) && Route::has($child['route']))
                    @php
                        $childActive = request()->routeIs($child['active_pattern'] ?? $child['route']);
                    @endphp
                    <a href="{{ route($child['route']) }}" class="{{ $linkClass }} {{ $childActive ? 'active' : '' }}" title="{{ $child['description'] ?? $child['title'] }}">
                        @if(!empty($child['icon']))
                            <i class="{{ $child['icon'] }}"></i>
                        @endif
                        <span>{{ $child['title'] }}</span>
                    </a>
                @endif
            @endforeach
        @endif
    @endforeach

@else
    {{-- النمط الافتراضي: قائمة Bootstrap العلوية القياسية (ul.navbar-nav > li.nav-item) --}}
    @foreach($menuItems as $item)
        @if(empty($item['children']))
            @if(isset($item['route']) && Route::has($item['route']))
                <li class="nav-item">
                    <a class="{{ $linkClass }} {{ request()->routeIs($item['active_pattern'] ?? $item['route']) ? 'active' : '' }}" 
                       href="{{ route($item['route']) }}">
                        @if(!empty($item['icon']))
                            <i class="{{ $item['icon'] }} me-1"></i>
                        @endif
                        <span>{{ $item['title'] }}</span>
                    </a>
                </li>
            @endif
        @else
            @php
                $isActive = false;
                if (!empty($item['active_pattern'])) {
                    $patterns = is_array($item['active_pattern']) ? $item['active_pattern'] : [$item['active_pattern']];
                    foreach ($patterns as $pattern) {
                        if (request()->is($pattern) || request()->routeIs($pattern)) {
                            $isActive = true;
                            break;
                        }
                    }
                }
            @endphp
            <li class="nav-item dropdown">
                <a class="{{ $btnClass }} dropdown-toggle {{ $isActive ? 'active' : '' }}" 
                   href="#" 
                   role="button" 
                   data-bs-toggle="dropdown" 
                   aria-expanded="false">
                    @if(!empty($item['icon']))
                        <i class="{{ $item['icon'] }} me-1"></i>
                    @endif
                    <span>{{ $item['title'] }}</span>
                </a>
                <ul class="dropdown-menu {{ $dropdownMenuClass }}">
                    @foreach($item['children'] as $child)
                        @if(isset($child['route']) && Route::has($child['route']))
                            <li>
                                <a class="{{ $dropdownItemClass }} {{ request()->routeIs($child['active_pattern'] ?? $child['route']) ? 'active' : '' }}" 
                                   href="{{ route($child['route']) }}">
                                    @if(!empty($child['icon']))
                                        <i class="{{ $child['icon'] }} me-2 text-muted"></i>
                                    @endif
                                    <span>{{ $child['title'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </li>
        @endif
    @endforeach
@endif
