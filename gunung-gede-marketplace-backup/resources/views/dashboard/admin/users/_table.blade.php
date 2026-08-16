@if($users->isEmpty())
    <p class="text-slate-500 text-sm text-center py-12">Belum ada pengguna.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                    <th class="py-3 px-4">Nama</th>
                    <th class="py-3 px-4">Email</th>
                    <th class="py-3 px-4">Role</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-slate-500">
                @foreach($users as $user)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-4 px-4 font-bold text-gede-700">
                            {{ $user->name }}
                            @if($user->basecamp)
                                <span class="text-[10px] text-slate-400 font-normal block">{{ $user->basecamp->name }}</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-xs">{{ $user->email }}</td>
                        <td class="py-4 px-4">
                            @if($user->isSuperAdmin())
                                <span class="bg-purple-100 text-purple-800 text-[10px] font-black px-2.5 py-1 ">SUPER ADMIN</span>
                            @elseif($user->isAdminBasecamp())
                                <span class="bg-blue-100 text-blue-800 text-[10px] font-black px-2.5 py-1 ">ADMIN BASECAMP</span>
                            @else
                                <span class="bg-gede-100 text-gede-800 text-[10px] font-black px-2.5 py-1 ">PENDAKI</span>
                            @endif
                        </td>
                        <td class="py-4 px-4">
                            @if($user->is_active)
                                <span class="bg-gede-100 text-gede-800 text-[10px] font-black px-2.5 py-1 ">AKTIF</span>
                            @else
                                <span class="bg-slate-100 text-slate-500 text-[10px] font-black px-2.5 py-1 ">NONAKTIF</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-right">
                            <div class="flex gap-2 justify-end">
                                <form action="{{ route('admin.users.toggle-active', $user->id) }}" method="POST" class="inline">
                                    @csrf
                                    <label class="toggle-switch">
                                        <input type="checkbox" {{ $user->is_active ? 'checked' : '' }} onchange="this.closest('form').submit()">
                                        <span class="toggle-slider"></span>
                                        <span class="toggle-label {{ $user->is_active ? 'text-gede-700' : 'text-slate-400' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </label>
                                </form>
                                <a href="{{ route('admin.users.edit', $user->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-2.5 py-1.5  transition">
                                    Edit
                                </a>
                                <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                    @csrf
                                    <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-2.5 py-1.5  transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">
        {{ $users->links() }}
    </div>
@endif
