<script setup lang="ts">
import { ref } from 'vue'

const chatOpen = ref(false)
const contactClicked = ref(false)

type Message = { from: 'agent' | 'customer'; text: string }

const messages: Message[] = [
  { from: 'agent', text: 'Hi there! 👋 What can I help you with?' },
  { from: 'customer', text: 'Hi! I ordered a jacket last week, but it still hasn\'t arrived.' },
  { from: 'agent', text: 'Sorry to hear that! Could you share your order number so I can check?' },
  { from: 'customer', text: 'Sure, it\'s #48213.' },
  { from: 'agent', text: 'Thanks! It looks like the package was delayed at the courier. It should arrive tomorrow.' },
  { from: 'customer', text: 'Great, thank you for checking!' },
  { from: 'agent', text: 'You\'re welcome! Is there anything else I can help with?' },
]

function toggleChat() {
  chatOpen.value = !chatOpen.value
}

function toggleContactForm() {
  contactClicked.value = !contactClicked.value
}
</script>

<template>
  <header class="sticky top-0 z-10 h-16 bg-gray-500 flex justify-between items-center px-4">
    <h1 class="text-white text-xl font-bold">Demo Site</h1>

    <a @click="toggleContactForm"
      class="mt-1 group text-white hover:text-gray-300 transition ease-in-out duration-300 text-lg font-medium"
      href="#">
      Contact us
      <div class="bg-gray-300 h-0.5 w-0 group-hover:w-full transition-all duration-500"></div>
    </a>

  </header>

  <main class="flex flex-col items-center w-full w- p-4">
    <div role="status" class="w-full max-w-6xl space-y-2.5 animate-pulse">
      <div role="status"
        class="space-y-8 animate-pulse md:space-y-0 md:space-x-8 rtl:space-x-reverse md:flex md:items-center">
        <div class="flex items-center justify-center w-full h-48 lg:h-64 bg-gray-300 rounded-base md:w-2/5 md:shrink-0">
          <svg class="w-11 h-11 text-fg-disabled" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
            height="24" fill="none" viewBox="0 0 24 24">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="m3 16 5-7 6 6.5m6.5 2.5L16 13l-4.286 6M14 10h.01M4 19h16a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z" />
          </svg>
        </div>
        <div class="w-full">
          <div class="h-2.5 bg-gray-300 rounded-full w-48 mb-4"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[95%] mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[88%] mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[92%] mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[72%]"></div>
        </div>
      </div>

      <hr class="my-8 border-2 rounded-full w-full border-gray-300 animate-pulse" />


      <div class="flex items-center w-full">
        <div class="h-2.5 bg-gray-300 rounded-full w-32"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-24"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[95%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-24"></div>
      </div>
      <div class="flex items-center w-full max-w-[80%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-80"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[95%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-24"></div>
      </div>
      <div class="flex items-center w-full max-w-[72%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-80"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[88%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-32"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-24"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[95%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-70"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[72%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-80"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[88%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-30"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[72%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-40"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-full">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-32"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>
      <div class="flex items-center w-full max-w-[72%]">
        <div class="h-2.5 bg-gray-300 rounded-full w-full"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-80"></div>
        <div class="h-2.5 ms-2 bg-gray-300 rounded-full w-full"></div>
      </div>

      <hr class="my-8 border-2 rounded-full w-full border-gray-300 animate-pulse" />

      <div role="status"
        class="space-y-8 animate-pulse md:space-y-0 md:space-x-8 rtl:space-x-reverse md:flex md:items-center">
        <div class="w-full">
          <div class="h-2.5 bg-gray-300 rounded-full w-48 mb-4"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[95%] mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full mb-2.5"></div>
          <div class="flex items-center w-full max-w-[88%] mb-2.5">
            <div class="h-2 bg-gray-300 rounded-full w-full"></div>
            <div class="h-2 ms-2 bg-gray-300 rounded-full w-30"></div>
            <div class="h-2 ms-2 bg-gray-300 rounded-full w-full"></div>
          </div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[92%] mb-2.5"></div>
          <div class="h-2 bg-gray-300 rounded-full max-w-[72%]"></div>
        </div>
        <div class="flex items-center justify-center w-full h-48 lg:h-64 bg-gray-300 rounded-base md:w-2/5 md:shrink-0">
          <svg class="w-11 h-11 text-fg-disabled" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
            height="24" fill="none" viewBox="0 0 24 24">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="m3 16 5-7 6 6.5m6.5 2.5L16 13l-4.286 6M14 10h.01M4 19h16a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z" />
          </svg>
        </div>
      </div>
    </div>

    <button type="button" @click="toggleChat"
      class="fixed bottom-4 right-4 w-14 h-14 rounded-full bg-gray-500 flex items-center justify-center shadow-lg cursor-pointer hover:bg-gray-600 transition hover:scale-103 ease-in-out duration-300">
      <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 -rotate-90 scale-50"
        leave-active-class="transition duration-300 ease-in" leave-to-class="opacity-0 rotate-90 scale-50">
        <svg v-if="!chatOpen" key="chat" width="40" viewBox="0 0 52.58503 39.304596" xmlns="http://www.w3.org/2000/svg"
          aria-hidden="true" class="absolute mt-1">
          <g transform="translate(-54.926302,-67.084216)">
            <rect fill="#ffffff" width="25" height="2.5" x="65" y="86" ry="1" />
            <path fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
              d="m 61.136837,68.084216 c -2.886632,0 -5.210535,2.323903 -5.210535,5.210535 V 94.13689 c 0,2.886631 2.323903,5.210534 5.210535,5.210534 h 3.161047 l -2.334741,6.041496 11.726933,-6.041496 h 27.610714 c 2.88664,0 5.21054,-2.323903 5.21054,-5.210534 V 73.294751 c 0,-2.886632 -2.3239,-5.210535 -5.21054,-5.210535 z" />
            <rect fill="#ffffff" width="30" height="2.5" x="65" y="80" ry="1" />
          </g>
        </svg>
        <svg v-else key="close" width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"
          aria-hidden="true" class="absolute">
          <path d="M5 5 L19 19 M19 5 L5 19" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" />
        </svg>
      </Transition>
    </button>


    <Transition enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 translate-y-4 scale-95" leave-active-class="transition duration-150 ease-in"
      leave-to-class="opacity-0 translate-y-4 scale-95">
      <div v-if="chatOpen"
        class="fixed bottom-20 right-4 w-80 h-96 bg-white rounded-lg shadow-xl origin-bottom-right flex flex-col overflow-hidden">

        <div class="flex-1 min-h-0 overflow-y-auto p-2 space-y-4">
          <template v-for="(message, i) in messages" :key="i">
            <div v-if="message.from === 'agent'" class="flex items-start justify-end gap-2.5">
              <div class="flex flex-col w-fit max-w-77 leading-1.5 p-2 bg-gray-500 rounded-s-base rounded-ee-base">
                <p class="text-sm text-white">{{ message.text }}</p>
              </div>
            </div>

            <div v-else class="flex items-start gap-2.5">
              <img class="w-8 h-8 rounded-full bg-gray-100 p-1" src="./assets/user.png" alt="Customer avatar">
              <div class="flex flex-col w-fit max-w-75 leading-1.5 p-2 bg-gray-200 rounded-e-base rounded-es-base">
                <p class="text-sm text-black">{{ message.text }}</p>
              </div>
            </div>
          </template>

          <div class="flex items-center justify-center w-full h-5">
            <p class="text-sm text-gray-500 animate-pulse">typing...</p>
          </div>
        </div>

        <div class="shrink-0 flex items-center justify-between w-full h-12 px-2 bg-gray-100">
          <input type="text" placeholder="Type a message..." class="w-60 h-8 p-2 rounded-base border border-gray-300" />

          <button type="button" aria-label="Send message"
            class="group w-10 h-8 rounded-base bg-gray-500 flex items-center justify-center cursor-pointer hover:bg-gray-600 transition ease-in-out duration-300 overflow-hidden">
            <svg width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"
              class="transition-transform duration-300 ease-out group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-active:translate-x-6 group-active:-translate-y-6">
              <path d="M22 2 L11 13" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
              <path d="M22 2 L15 22 L11 13 L2 9 Z" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            </svg>
          </button>
        </div>
      </div>
    </Transition>


    <span class="fixed size-3 bottom-17 right-5">
      <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-sky-400 opacity-75"></span>
      <span class="relative inline-flex size-3 rounded-full bg-sky-500"></span>
    </span>

    <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-150 ease-in" leave-to-class="opacity-0">
      <div v-if="contactClicked" class="fixed inset-0 z-20 flex items-center justify-center bg-black/40 p-4"
        @click.self="toggleContactForm">
        <div role="dialog" aria-modal="true" aria-labelledby="contact-title"
          class="flex w-full max-w-md sm:max-w-lg max-h-[calc(100dvh-2rem)] bg-white rounded-lg shadow-xl flex-col overflow-hidden">
          <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6 space-y-4">
            <div class="flex items-center justify-between mb-4">
              <h2 id="contact-title" class="text-lg sm:text-xl font-bold">Contact Us</h2>
              <button type="button" aria-label="Close contact form" @click="toggleContactForm"
                class="w-8 h-8 flex items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 cursor-pointer">
                <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 5 L19 19 M19 5 L5 19" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" />
                </svg>
              </button>
            </div>
            <form class="space-y-4" @submit.prevent>
              <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                <input type="text" id="name" name="name"
                  class="mt-1 block w-full p-2 rounded-base border border-gray-300 shadow-sm text-base sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
              </div>
              <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" id="email" name="email"
                  class="mt-1 block w-full p-2 rounded-base border border-gray-300 shadow-sm text-base sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
              </div>
              <div>
                <label for="message" class="block text-sm font-medium text-gray-700">Message</label>
                <textarea id="message" name="message" rows="4"
                  class="mt-1 block w-full p-2 rounded-base border border-gray-300 shadow-sm text-base sm:text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
              </div>
              <button type="submit"
                class="w-full py-2 px-4 bg-gray-500 text-white rounded-base hover:bg-gray-600 transition ease-in-out duration-300 cursor-pointer">Send</button>
            </form>
          </div>
        </div>
      </div>
    </Transition>
  </main>


</template>
