<template>
  <div>
    <!-- Header -->
    <div class="sm:flex sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Tasks</h1>
        <p class="mt-1 text-sm text-gray-500">Manage and track all your tasks.</p>
      </div>

      <!-- Filtering -->
      <div class="mt-4 sm:mt-0 flex flex-col gap-2 sm:items-end">
        <!-- Search -->
        <div class="relative w-full sm:w-64">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z" />
            </svg>
          </div>
          <input
            v-model="nameFilter"
            @input="fetchTasks"
            type="text"
            placeholder="Search tasks…"
            class="block w-full rounded-md border border-gray-300 py-2 pl-9 pr-3 text-sm text-gray-900 placeholder-gray-400 shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
          />
        </div>

        <!-- Status tabs -->
        <div class="flex w-full sm:w-64 rounded-md border border-gray-200 bg-gray-50 p-0.5 text-xs">
          <button
            @click="setStatusFilter('all')"
            :class="statusFilter === 'all' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
            class="flex-1 rounded px-2 py-1.5 font-medium transition-colors focus:outline-none"
          >
            All
          </button>
          <button
            @click="setStatusFilter('todo')"
            :class="statusFilter === 'todo' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
            class="flex-1 rounded px-2 py-1.5 font-medium transition-colors focus:outline-none"
          >
            To Do
          </button>
          <button
            @click="setStatusFilter('in_progress')"
            :class="statusFilter === 'in_progress' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
            class="flex-1 rounded px-2 py-1.5 font-medium transition-colors focus:outline-none"
          >
            In Progress
          </button>
          <button
            @click="setStatusFilter('done')"
            :class="statusFilter === 'done' ? 'bg-white text-primary-700 shadow-sm' : 'text-gray-500 hover:text-gray-700'"
            class="flex-1 rounded px-2 py-1.5 font-medium transition-colors focus:outline-none"
          >
            Done
          </button>
        </div>
      </div>

      <div class="mt-4 sm:mt-0">
        <router-link
          to="/tasks/create"
          class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition-colors"
        >
          + New Task
        </router-link>
      </div>
    </div>

    <!-- Loading state -->
    <div v-if="loading" class="mt-10 flex justify-center">
      <div class="text-gray-400 text-sm">Loading tasks…</div>
    </div>

    <!-- Empty state -->
    <div v-else-if="tasks.length === 0" class="mt-10 text-center py-16 bg-white rounded-xl border-2 border-dashed border-gray-200">
      <p class="text-gray-500 font-medium">No tasks yet.</p>
      <p class="text-gray-400 text-sm mt-1">Get started by creating your first task.</p>
      <router-link
        to="/tasks/create"
        class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 transition-colors"
      >
        Create task
      </router-link>
    </div>

    <!-- Task table -->
    <div v-else class="mt-6 overflow-hidden shadow-sm ring-1 ring-black/5 rounded-xl">
      <table class="min-w-full divide-y divide-gray-200 bg-white">
        <thead>
          <tr class="bg-gray-50">
            <th class="py-3.5 pl-6 pr-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Task</th>
            <th class="px-3 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
            <th class="px-3 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Priority</th>
            <th class="px-3 py-3.5 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Due Date</th>
            <th class="relative py-3.5 pl-3 pr-6"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr
            v-for="task in tasks"
            :key="task.id"
            class="hover:bg-gray-50 transition-colors cursor-pointer"
            @click="viewTask(task.id)"
          >
            <td class="py-4 pl-6 pr-3">
              <div class="font-medium text-gray-900 text-sm">{{ task.name }}</div>
              <div v-if="task.description" class="text-gray-400 text-xs mt-0.5 max-w-xs truncate">
                {{ task.description }}
              </div>
            </td>
            <td class="px-3 py-4">
              <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass(task.status)">
                {{ statusLabel(task.status) }}
              </span>
            </td>
            <td class="px-3 py-4">
              <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="priorityClass(task.priority)">
                {{ task.priority }}
              </span>
            </td>
            <td class="px-3 py-4 text-sm text-gray-500">
              <span v-if="task.due_date" :class="isOverdue(task) ? 'text-red-600 font-medium' : ''">
                {{ formatDate(task.due_date) }}
              </span>
              <span v-else class="text-gray-300">—</span>
            </td>
            <td class="py-4 pl-3 pr-6 text-right" @click.stop>
              <div class="flex justify-end space-x-3">
                <router-link
                  :to="`/tasks/${task.id}/edit`"
                  class="text-sm text-primary-600 hover:text-primary-800 font-medium"
                >
                  Edit
                </router-link>
                <button
                  @click="deleteTask(task.id)"
                  class="text-sm text-red-500 hover:text-red-700 font-medium"
                >
                  Delete
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../composables/useApi.js';

const router = useRouter();
const tasks = ref([]);
const loading = ref(true);
const statusFilter = ref('all');
const nameFilter = ref('');
let requestSequence = 0;

const buildFilteredEndpoint = () => {
  const status = statusFilter.value;
  const name = nameFilter.value.trim();

  if (name === '') {
    return `/tasks/filtered/${status}`;
  }

  return `/tasks/filtered/${status}/${encodeURIComponent(name)}`;
};

const fetchTasks = async () => {
  const currentRequest = ++requestSequence;
  loading.value = true;
  try {
    const response = await api.get(buildFilteredEndpoint());

    // Ignore stale responses when user types quickly and multiple requests overlap.
    if (currentRequest === requestSequence) {
      tasks.value = response.data;
    }
  } catch (err) {
    if (currentRequest === requestSequence) {
      console.error('Failed to fetch tasks:', err);
    }
  } finally {
    if (currentRequest === requestSequence) {
      loading.value = false;
    }
  }
};

const setStatusFilter = async (status) => {
  if (statusFilter.value === status) return;
  statusFilter.value = status;
  await fetchTasks();
};

const deleteTask = async (id) => {
  if (!confirm('Delete this task? This cannot be undone.')) return;
  try {
    await api.delete(`/tasks/${id}`);
    tasks.value = tasks.value.filter((t) => t.id !== id);
  } catch (err) {
    console.error('Failed to delete task:', err);
  }
};

const viewTask = (id) => {
  router.push({ name: 'TaskShow', params: { id } });
};

const statusClass = (status) => {
  const map = {
    todo: 'bg-gray-100 text-gray-700',
    in_progress: 'bg-yellow-100 text-yellow-800',
    done: 'bg-green-100 text-green-800',
  };
  return map[status] ?? 'bg-gray-100 text-gray-700';
};

const statusLabel = (status) => {
  const map = { todo: 'To Do', in_progress: 'In Progress', done: 'Done' };
  return map[status] ?? status;
};

const priorityClass = (priority) => {
  const map = {
    low: 'bg-blue-100 text-blue-800',
    medium: 'bg-orange-100 text-orange-800',
    high: 'bg-red-100 text-red-800',
  };
  return map[priority] ?? 'bg-gray-100 text-gray-700';
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
};

const isOverdue = (task) => {
  if (!task.due_date || task.status === 'done') return false;
  return new Date(task.due_date) < new Date();
};

onMounted(fetchTasks);
</script>
