<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import TextInput from '@/Components/TextInput.vue'

const props = defineProps({
    users: Object,
    search: String,
    stats: Object,
})

// The server searches all users, a moment after the last key press.
const term = ref(props.search)
let timer = null

watch(term, () => {
    clearTimeout(timer)
    timer = setTimeout(() => {
        const search = term.value.trim()

        router.get(route('admin'), search ? { search } : {}, {
            only: ['users', 'search'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        })
    }, 300)
})

onBeforeUnmount(() => clearTimeout(timer))

const formatNumber = (value) => {
    return new Intl.NumberFormat('en-US').format(value)
}

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    })
}
</script>

<template>
    <Head>
        <title>Admin</title>
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Admin
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Stats -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Users</div>
                        <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            {{ formatNumber(stats.totalUsers) }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">New this week</div>
                        <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            {{ formatNumber(stats.newThisWeek) }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Pages created</div>
                        <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            {{ formatNumber(stats.totalPages) }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Revenue tracked</div>
                        <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">
                            ${{ formatNumber(stats.totalRevenue) }}
                        </div>
                    </div>
                </div>

                <!-- Users table -->
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg">
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Users
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                ({{ formatNumber(users.total) }})
                            </span>
                        </h3>
                        <TextInput
                            v-model="term"
                            type="search"
                            class="w-full sm:w-72"
                            placeholder="Search name, email or page"
                        />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr class="text-left text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3 font-medium">User</th>
                                    <th class="px-4 py-3 font-medium">Sign-in</th>
                                    <th class="px-4 py-3 font-medium">Page</th>
                                    <th class="px-4 py-3 font-medium text-right">Projects</th>
                                    <th class="px-4 py-3 font-medium text-right">Revenue</th>
                                    <th class="px-4 py-3 font-medium">Joined</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr
                                    v-for="user in users.data"
                                    :key="user.id"
                                    class="text-gray-900 dark:text-gray-100"
                                >
                                    <td class="px-4 py-3">
                                        <div class="font-medium">{{ user.name }}</div>
                                        <div class="text-gray-500 dark:text-gray-400">{{ user.email }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="user.google
                                                ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300'
                                                : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300'"
                                        >
                                            {{ user.google ? 'Google' : 'Email' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a
                                            v-if="user.page"
                                            :href="route('public-page', user.page.slug)"
                                            target="_blank"
                                            class="text-indigo-600 hover:underline dark:text-indigo-400"
                                        >
                                            /grid/{{ user.page.slug }}
                                        </a>
                                        <span v-else class="text-gray-400 dark:text-gray-500">None</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">{{ user.projectsCount }}</td>
                                    <td class="px-4 py-3 text-right">${{ formatNumber(user.totalRevenue) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ formatDate(user.createdAt) }}</td>
                                </tr>
                                <tr v-if="users.data.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        No users found.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <nav
                        v-if="users.lastPage > 1"
                        aria-label="Pages of users"
                        class="p-4 flex items-center justify-between gap-3 text-sm text-gray-500 dark:text-gray-400"
                    >
                        <Link
                            v-if="users.previousUrl"
                            :href="users.previousUrl"
                            class="text-indigo-600 hover:underline dark:text-indigo-400"
                        >
                            Previous
                        </Link>
                        <span v-else>Previous</span>
                        <span>Page {{ users.currentPage }} of {{ users.lastPage }}</span>
                        <Link
                            v-if="users.nextUrl"
                            :href="users.nextUrl"
                            class="text-indigo-600 hover:underline dark:text-indigo-400"
                        >
                            Next
                        </Link>
                        <span v-else>Next</span>
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
