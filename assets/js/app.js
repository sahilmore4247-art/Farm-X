/**
 * Farm-X - Interactive Client Engine
 */

document.addEventListener('DOMContentLoaded', () => {
  initUserDropdown();
  initHeroCarousel();
  initMarketplaceFilters();
  initModals();
  initCalculators();
  initChatEngine();
});

// Hero 4-Card Carousel Slider
function initHeroCarousel() {
  const track = document.getElementById('heroCarouselTrack');
  const prevBtn = document.getElementById('heroPrevBtn');
  const nextBtn = document.getElementById('heroNextBtn');
  if (!track || !prevBtn || !nextBtn) return;

  const slides = Array.from(track.querySelectorAll('.hero-slide-item'));
  if (slides.length <= 4) {
    prevBtn.style.opacity = '0.45';
    nextBtn.style.opacity = '0.45';
    return;
  }

  let offset = 0;
  const visibleCount = 4;

  function renderSlides() {
    slides.forEach((el, idx) => {
      const inWindow = idx >= offset && idx < offset + visibleCount;
      el.style.display = inWindow ? 'flex' : 'none';
    });
  }

  prevBtn.addEventListener('click', () => {
    offset = offset > 0 ? offset - 1 : Math.max(0, slides.length - visibleCount);
    renderSlides();
  });

  nextBtn.addEventListener('click', () => {
    offset = (offset + visibleCount < slides.length) ? offset + 1 : 0;
    renderSlides();
  });
}

// Helper for visual category cards
window.selectCategoryFilter = function(catName) {
  const targetPill = document.querySelector(`.cat-pill[data-category="${catName}"]`);
  if (targetPill) {
    targetPill.click();
  }
  const market = document.getElementById('marketplace');
  if (market) {
    market.scrollIntoView({ behavior: 'smooth' });
  }
};

// Toast Notification System
window.showToast = function(message, type = 'success') {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <span>${type === 'success' ? '🌱' : '⚠️'}</span>
    <div>${message}</div>
  `;

  container.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    toast.style.transition = 'all 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 4000);
};

// Navbar User Menu Dropdown
function initUserDropdown() {
  const userPill = document.getElementById('userMenuPill');
  const dropdown = document.getElementById('userDropdownMenu');

  if (userPill && dropdown) {
    userPill.addEventListener('click', (e) => {
      e.stopPropagation();
      dropdown.classList.toggle('show');
    });

    document.addEventListener('click', (e) => {
      if (!userPill.contains(e.target)) {
        dropdown.classList.remove('show');
      }
    });
  }
}

// 1-Click Quick Demo User Switcher
window.switchDemoUser = async function(role) {
  try {
    const res = await fetch(`api/auth.php?action=switch_demo&role=${encodeURIComponent(role)}`);
    const data = await res.json();
    if (data.success) {
      showToast(`Switched account to: ${data.user.name} (${data.user.role})!`);
      setTimeout(() => {
        window.location.reload();
      }, 700);
    } else {
      showToast(data.message || 'Could not switch user', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Failed to switch user', 'error');
  }
};

// Marketplace Live Search & Category Filtering
function initMarketplaceFilters() {
  const searchInput = document.getElementById('filterSearch');
  const catPills = document.querySelectorAll('.cat-pill');
  const categorySelect = document.getElementById('filterCategory');
  const typeSelect = document.getElementById('filterFarmingType');
  const sortSelect = document.getElementById('filterSort');
  const stateSelect = document.getElementById('filterState');
  const produceGrid = document.getElementById('produceGrid');
  const resultsCounter = document.getElementById('resultsCount');

  if (!produceGrid) return; // Not on marketplace page

  const initialActivePill = document.querySelector('.cat-pill.active');
  let activeCategory = initialActivePill ? initialActivePill.dataset.category : 'All';
  if (activeCategory.toLowerCase() === 'all') activeCategory = 'all';

  // Check if URL has ?farmer= query parameter
  const urlParams = new URLSearchParams(window.location.search);
  const farmerParam = urlParams.get('farmer');
  if (farmerParam && searchInput && !searchInput.value) {
    searchInput.value = farmerParam;
  }

  function applyFilters() {
    const searchQuery = (searchInput ? searchInput.value : '').toLowerCase().trim();
    const selectedType = typeSelect ? typeSelect.value : 'all';
    const selectedState = stateSelect ? stateSelect.value : 'all';
    const selectedSort = sortSelect ? sortSelect.value : 'latest';

    const cards = Array.from(produceGrid.querySelectorAll('.crop-card'));
    let visibleCount = 0;

    cards.forEach(card => {
      const title = (card.dataset.title || '').toLowerCase();
      const variety = (card.dataset.variety || '').toLowerCase();
      const category = (card.dataset.category || '').toLowerCase();
      const farmer = (card.dataset.farmer || '').toLowerCase();
      const farmingType = (card.dataset.type || '').toLowerCase();
      const state = (card.dataset.state || '').toLowerCase();
      const location = (card.dataset.location || '').toLowerCase();

      let matchesSearch = true;
      if (searchQuery) {
        matchesSearch = title.includes(searchQuery) || 
                        variety.includes(searchQuery) || 
                        farmer.includes(searchQuery) ||
                        category.includes(searchQuery) ||
                        location.includes(searchQuery);
      }

      let matchesCat = (activeCategory === 'all') || (category === activeCategory.toLowerCase());
      let matchesType = (selectedType === 'all') || (farmingType.includes(selectedType.toLowerCase()));
      let matchesState = (selectedState === 'all') || (state.includes(selectedState.toLowerCase()));

      if (matchesSearch && matchesCat && matchesType && matchesState) {
        card.style.display = 'flex';
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    });

    // Sorting
    const visibleCards = cards.filter(c => c.style.display !== 'none');
    if (selectedSort === 'price_asc') {
      visibleCards.sort((a, b) => parseFloat(a.dataset.price) - parseFloat(b.dataset.price));
    } else if (selectedSort === 'price_desc') {
      visibleCards.sort((a, b) => parseFloat(b.dataset.price) - parseFloat(a.dataset.price));
    } else if (selectedSort === 'quantity_desc') {
      visibleCards.sort((a, b) => parseFloat(b.dataset.quantity) - parseFloat(a.dataset.quantity));
    }

    visibleCards.forEach(c => produceGrid.appendChild(c));

    if (resultsCounter) {
      resultsCounter.textContent = `${visibleCount} yields available`;
    }

    // Show empty state if 0 results
    let emptyState = document.getElementById('filterEmptyState');
    if (visibleCount === 0) {
      if (!emptyState) {
        emptyState = document.createElement('div');
        emptyState.id = 'filterEmptyState';
        emptyState.className = 'filter-empty';
        emptyState.style.gridColumn = '1 / -1';
        emptyState.style.textAlign = 'center';
        emptyState.style.padding = '48px 20px';
        emptyState.style.background = '#ffffff';
        emptyState.style.borderRadius = '16px';
        emptyState.style.border = '1px dashed #cbd5e1';
        emptyState.innerHTML = `
          <div style="font-size: 2.8rem; margin-bottom: 12px;">🌾</div>
          <h3 style="font-size: 1.25rem; font-weight: 700; color: #0f172a; margin-bottom: 6px;">No produce found matching your criteria</h3>
          <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 16px;">Try clearing filters or search for another grain, vegetable, or fruit.</p>
          <button class="btn btn-primary btn-sm" onclick="resetFilters()">Reset All Filters</button>
        `;
        produceGrid.appendChild(emptyState);
      }
      emptyState.style.display = 'block';
    } else if (emptyState) {
      emptyState.style.display = 'none';
    }
  }

  window.resetFilters = function() {
    if (searchInput) searchInput.value = '';
    if (typeSelect) typeSelect.value = 'all';
    if (stateSelect) stateSelect.value = 'all';
    if (sortSelect) sortSelect.value = 'latest';
    activeCategory = 'all';
    catPills.forEach(p => p.classList.toggle('active', p.dataset.category === 'all'));
    applyFilters();
  };

  // Event Listeners
  if (searchInput) {
    searchInput.addEventListener('input', applyFilters);
  }
  if (typeSelect) typeSelect.addEventListener('change', applyFilters);
  if (stateSelect) stateSelect.addEventListener('change', applyFilters);
  if (sortSelect) sortSelect.addEventListener('change', applyFilters);

  catPills.forEach(pill => {
    pill.addEventListener('click', (e) => {
      e.preventDefault();
      catPills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      activeCategory = pill.dataset.category.toLowerCase() === 'all' ? 'all' : pill.dataset.category;
      applyFilters();
    });
  });

  // Apply initial preset filters (from URL ?category= or ?farmer=)
  if (activeCategory !== 'all' || (searchInput && searchInput.value)) {
    applyFilters();
  }
}

// Modals Handler
function initModals() {
  document.querySelectorAll('[data-modal-open]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const modalId = btn.getAttribute('data-modal-open');
      const target = document.getElementById(modalId);
      if (target) {
        target.classList.add('active');
      }
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal-overlay');
      if (modal) modal.classList.remove('active');
    });
  });

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) {
        overlay.classList.remove('active');
      }
    });
  });
}

// Price & Total Calculator on Yield Detail Page
function initCalculators() {
  const qtyInput = document.getElementById('calcQuantity');
  const pricePerUnit = document.getElementById('calcUnitPrice');
  const totalDisplay = document.getElementById('calcTotalPrice');

  if (qtyInput && pricePerUnit && totalDisplay) {
    const unitPrice = parseFloat(pricePerUnit.value) || 0;
    
    function recalc() {
      const qty = parseFloat(qtyInput.value) || 0;
      const total = qty * unitPrice;
      totalDisplay.textContent = '₹' + total.toLocaleString('en-IN', { maximumFractionDigits: 2 });
    }

    qtyInput.addEventListener('input', recalc);
    recalc();
  }
}

// Direct Chat Real-time Engine
function initChatEngine() {
  const chatMessagesBox = document.getElementById('chatMessagesScroll');
  const chatForm = document.getElementById('chatMessageForm');
  const chatInput = document.getElementById('chatMessageInput');
  const conversationIdInput = document.getElementById('activeConversationId');

  if (!chatMessagesBox || !conversationIdInput) return; // Not on chat page

  const convId = conversationIdInput.value;

  // Scroll messages to bottom
  function scrollToBottom() {
    chatMessagesBox.scrollTop = chatMessagesBox.scrollHeight;
  }
  scrollToBottom();

  // Send message via AJAX
  if (chatForm) {
    chatForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const text = chatInput.value.trim();
      if (!text) return;

      chatInput.value = '';

      try {
        const formData = new FormData();
        formData.append('conversation_id', convId);
        formData.append('message', text);
        formData.append('type', 'text');

        const res = await fetch('api/chat.php?action=send_message', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();

        if (data.success) {
          appendMessageUI(data.message_item, true);
          scrollToBottom();
        } else {
          showToast(data.message || 'Failed to send', 'error');
        }
      } catch (err) {
        console.error(err);
        showToast('Error sending message', 'error');
      }
    });
  }

  // Quick chips
  document.querySelectorAll('.quick-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      if (chatInput) {
        chatInput.value = chip.textContent;
        chatInput.focus();
      }
    });
  });

  // Polling for live updates every 3.5 seconds
  let lastMessageId = parseInt(chatMessagesBox.dataset.lastId || 0);

  setInterval(async () => {
    try {
      const res = await fetch(`api/chat.php?action=fetch_messages&conversation_id=${convId}&since_id=${lastMessageId}`);
      const data = await res.json();
      if (data.success && data.messages && data.messages.length > 0) {
        data.messages.forEach(msg => {
          appendMessageUI(msg, msg.is_me);
          lastMessageId = Math.max(lastMessageId, msg.id);
        });
        scrollToBottom();
      }
    } catch (e) {
      // quiet poll
    }
  }, 3500);

  function appendMessageUI(msg, isMe) {
    // Check if message already exists
    if (document.getElementById(`msg-${msg.id}`)) return;

    const row = document.createElement('div');
    row.id = `msg-${msg.id}`;
    row.className = `chat-bubble-row ${isMe ? 'sent' : 'received'}`;

    let bubbleContent = '';
    if (msg.message_type === 'offer' && msg.offer_data) {
      const off = typeof msg.offer_data === 'string' ? JSON.parse(msg.offer_data) : msg.offer_data;
      bubbleContent = `
        <div class="chat-bubble">
          <div>${escapeHtml(msg.message)}</div>
          <div class="chat-offer-card">
            <div class="chat-offer-header">
              <span>🌾 Negotiation Offer</span>
              <span class="badge ${off.status === 'accepted' ? 'badge-green' : (off.status === 'rejected' ? 'badge-amber' : 'badge-blue')}">${off.status || 'Pending'}</span>
            </div>
            <div class="chat-offer-price">₹${off.price} <span style="font-size:0.8rem; font-weight:normal; color:#64748b;">/ ${off.unit}</span></div>
            <div style="font-size: 0.85rem; color:#475569; margin-bottom: 8px;">Proposed Quantity: <strong>${off.quantity} ${off.unit}</strong></div>
            <div style="font-size: 0.82rem; color:#64748b;">Estimated Total: <strong>₹${(off.price * off.quantity).toLocaleString('en-IN')}</strong></div>
            ${(!isMe && off.status === 'pending') ? `
              <div class="chat-offer-actions">
                <button class="btn btn-primary btn-sm" onclick="respondToOffer(${msg.id}, 'accepted')">Accept Offer</button>
                <button class="btn btn-outline btn-sm" onclick="respondToOffer(${msg.id}, 'rejected')">Decline</button>
              </div>
            ` : ''}
          </div>
        </div>
      `;
    } else {
      bubbleContent = `
        <div class="chat-bubble">${escapeHtml(msg.message)}</div>
      `;
    }

    row.innerHTML = `
      ${bubbleContent}
      <div class="chat-time">${msg.time_formatted || 'Just now'}</div>
    `;

    chatMessagesBox.appendChild(row);
  }
}

// Respond to offer inside chat (Accept / Decline)
window.respondToOffer = async function(messageId, status) {
  try {
    const formData = new FormData();
    formData.append('message_id', messageId);
    formData.append('status', status);

    const res = await fetch('api/chat.php?action=respond_offer', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();
    if (data.success) {
      showToast(`Offer marked as ${status}!`);
      setTimeout(() => window.location.reload(), 600);
    } else {
      showToast(data.message || 'Could not update offer', 'error');
    }
  } catch (e) {
    showToast('Failed to respond to offer', 'error');
  }
};

// Start or Open Chat with Farmer from Listing Page
window.startChatWithFarmer = async function(listingId, farmerId) {
  try {
    const formData = new FormData();
    formData.append('listing_id', listingId);
    formData.append('farmer_id', farmerId);

    const res = await fetch('api/chat.php?action=init_conversation', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();
    if (data.success) {
      window.location.href = `chat.php?id=${data.conversation_id}`;
    } else {
      if (data.require_login) {
        showToast('Please login as Buyer or Farmer to start chatting', 'error');
        setTimeout(() => window.location.href = 'login.php', 1200);
      } else {
        showToast(data.message || 'Could not open chat', 'error');
      }
    }
  } catch (err) {
    console.error(err);
    showToast('Error opening chat conversation', 'error');
  }
};

// Toggle Favorite Crop
window.toggleFavorite = async function(listingId, btnElement) {
  try {
    const formData = new FormData();
    formData.append('listing_id', listingId);
    const res = await fetch('api/favorites.php?action=toggle', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();
    if (data.success) {
      const icon = btnElement.querySelector('i');
      if (data.is_favorited) {
        btnElement.style.color = '#dc2626';
        if (icon) { icon.classList.remove('fa-regular'); icon.classList.add('fa-solid'); }
        showToast('Added to your saved harvests!');
      } else {
        btnElement.style.color = 'var(--muted)';
        if (icon) { icon.classList.remove('fa-solid'); icon.classList.add('fa-regular'); }
        showToast('Removed from saved harvests');
      }
    } else if (data.require_login) {
      showToast('Please log in to save crops', 'error');
    }
  } catch (e) {
    console.error(e);
  }
};

function escapeHtml(string) {
  const entityMap = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  };
  return String(string).replace(/[&<>"']/g, s => entityMap[s]);
}
