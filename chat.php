<?php
/**
 * PAGE 5 & PAGE 6: AI Travel Assistant & Multi-Agent Architecture Console
 */

require_once __DIR__ . '/../includes/auth.php';
$user = require_login();
$userId = (int) $user['user_id'];
$pdo = db();

$prefillPrompt = sanitize_text($_GET['prompt'] ?? '', 500);
$aiConfigured = tg_env('AI_API_KEY', '') !== '' && tg_env('AI_API_ENDPOINT', '') !== '';

// User trips for optional context binding
$tripsStmt = $pdo->prepare('SELECT trip_id, title, destination, total_days FROM trips WHERE user_id = ? ORDER BY created_at DESC');
$tripsStmt->execute([$userId]);
$userTrips = $tripsStmt->fetchAll();

// Load conversation history
$histStmt = $pdo->prepare('SELECT * FROM ai_conversations WHERE user_id = ? ORDER BY message_id ASC LIMIT 60');
$histStmt->execute([$userId]);
$messages = $histStmt->fetchAll();

$pageTitle = 'AI Travel Assistant — TravelGenie';
$activeMenu = 'assistant';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="tg-workspace-shell">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="tg-workspace-main">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h2 class="mb-1">AI Travel Assistant</h2>
        <p class="small text-muted mb-0">Natural-language trip brainstorming powered by the TravelGenie 5-Agent Orchestrator.</p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if ($aiConfigured): ?>
          <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
            <i class="bi bi-cpu me-1"></i> Live AI Connected
          </span>
        <?php else: ?>
          <span class="badge bg-warning-subtle text-dark rounded-pill px-3 py-2">
            <i class="bi bi-info-circle me-1"></i> Rule-Based Demonstration Mode
          </span>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" id="clearChatBtn">
          <i class="bi bi-trash me-1"></i> Clear Chat
        </button>
      </div>
    </div>

    <?php if (!$aiConfigured): ?>
    <div class="alert alert-light border rounded-4 small mb-4 d-flex align-items-center gap-2">
      <i class="bi bi-robot text-tg-ocean fs-5"></i>
      <div>
        <strong>Transparent Mode Notice:</strong> No external AI API key is configured in <code>config/env.php</code>. Responses below are generated locally by TravelGenie's deterministic <strong>Rule-Based Demonstration Mode</strong> using your MySQL destination catalog and budget rules.
      </div>
    </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Chat Interface -->
      <div class="col-lg-8">
        <div class="tg-card p-3 p-md-4">
          <!-- Context & Chips -->
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
              <label for="aiTripContext" class="small fw-semibold text-muted mb-0">Trip Context:</label>
              <select id="aiTripContext" class="form-select form-select-sm rounded-pill" style="width: auto;">
                <option value="">General Planning</option>
                <?php foreach ($userTrips as $ut): ?>
                  <option value="<?= (int) $ut['trip_id'] ?>"><?= e($ut['title']) ?> (<?= e($ut['destination']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Suggested Chips -->
          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php
            $chips = [
              'I want to visit Goa for 4 days with two friends. My budget is ₹20,000 per person. I love beaches, adventure and local food.',
              'Plan a 3-day cultural trip to Jaipur for 2 people under ₹25,000 total.',
              'Suggest a 5-day relaxed nature trip to Alleppey & Munnar for a family of 4.',
            ];
            foreach ($chips as $chip):
            ?>
            <button type="button" class="btn btn-sm btn-light border rounded-pill tg-chip-btn text-start" style="font-size:0.78rem;">
              <?= e($chip) ?>
            </button>
            <?php endforeach; ?>
          </div>

          <!-- Messages -->
          <div class="tg-chat-window mb-3" id="chatWindow">
            <?php if (empty($messages)): ?>
              <div class="tg-bubble tg-bubble-assistant mb-3">
                <div class="fw-semibold small text-tg-ocean mb-1">TravelGenie Assistant</div>
                Hello <?= e($user['name']) ?>! Tell me where you want to go, how many days, your group size, budget, and interests. I will coordinate our 5 planning modules to propose a structured itinerary and budget breakdown.
              </div>
            <?php else: ?>
              <?php foreach ($messages as $m):
                $isUser = $m['sender'] === 'user';
                $hasStruct = !$isUser && !empty($m['structured_payload']);
              ?>
              <div class="mb-3 d-flex flex-column <?= $isUser ? 'align-items-end' : 'align-items-start' ?>">
                <div class="tg-bubble <?= $isUser ? 'tg-bubble-user' : 'tg-bubble-assistant' ?>">
                  <?php if (!$isUser): ?>
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-1">
                      <span class="fw-semibold small text-tg-ocean">TravelGenie</span>
                      <span class="badge bg-light text-muted border rounded-pill" style="font-size:0.68rem;">
                        <?= $m['mode'] === 'live_ai' ? 'Live AI' : 'Rule-Based Demo' ?>
                      </span>
                    </div>
                  <?php endif; ?>
                  <div style="white-space: pre-line;"><?= e($m['message_text']) ?></div>

                  <?php if (!$isUser): ?>
                    <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
                      <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2 tg-save-msg-btn" data-msg-id="<?= (int) $m['message_id'] ?>">
                        <i class="bi <?= (int) $m['is_saved'] === 1 ? 'bi-bookmark-check-fill text-success' : 'bi-bookmark' ?> me-1"></i>
                        <?= (int) $m['is_saved'] === 1 ? 'Saved' : 'Save' ?>
                      </button>
                      <?php if ($hasStruct): ?>
                      <button type="button" class="btn btn-sm btn-tg-primary rounded-pill py-0 px-3 tg-create-from-ai-btn" data-msg-id="<?= (int) $m['message_id'] ?>">
                        <i class="bi bi-calendar-plus me-1"></i> Create Trip From This Plan
                      </button>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- Typing Indicator -->
          <div class="small text-muted mb-2 d-none" id="typingIndicator">
            <span class="spinner-border spinner-border-sm text-tg-teal me-1"></span>
            Coordinating Destination, Itinerary, Budget, Route &amp; Group agents...
          </div>

          <!-- Input Form -->
          <form id="aiChatForm" class="d-flex gap-2">
            <input type="text" class="form-control rounded-pill px-4" id="aiPromptInput" value="<?= e($prefillPrompt) ?>" placeholder="Ask TravelGenie to plan, estimate budget, or refine an itinerary..." required>
            <button type="submit" class="btn btn-tg-primary rounded-pill px-4 flex-shrink-0">
              <i class="bi bi-send me-1"></i> Send
            </button>
          </form>
        </div>
      </div>

      <!-- Multi-Agent Architecture Panel (PAGE 6) -->
      <div class="col-lg-4">
        <div class="tg-card p-4">
          <span class="tg-section-badge mb-2"><i class="bi bi-diagram-3"></i> Multi-Agent Core</span>
          <h5 class="mb-2">5 Logical Planning Agents</h5>
          <p class="small text-muted mb-3">Implemented as modular PHP services coordinated by <code>agents/orchestrator.php</code>.</p>

          <div class="d-flex flex-column gap-2">
            <?php
            $agentCards = [
              ['A. Destination Agent', 'destination_agent.php', 'Matches MySQL attractions & local insights to interests.'],
              ['B. Itinerary Agent', 'itinerary_agent.php', 'Arranges day-wise morning/afternoon/evening slots by pace.'],
              ['C. Budget Agent', 'budget_agent.php', 'Splits totals across 6 categories & detects overruns.'],
              ['D. Route Agent', 'route_agent.php', 'Sequences stops & coordinates for map display.'],
              ['E. Group Agent', 'group_agent.php', 'Handles shared member preferences & roles.'],
            ];
            foreach ($agentCards as $ac):
            ?>
            <div class="p-3 rounded-4 bg-light border">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <strong class="small text-tg-navy"><?= e($ac[0]) ?></strong>
                <span class="badge bg-success-subtle text-success rounded-pill" style="font-size:0.68rem;">Active Module</span>
              </div>
              <p class="mb-1 text-muted" style="font-size:0.78rem;"><?= e($ac[2]) ?></p>
              <code style="font-size:0.7rem;">agents/<?= e($ac[1]) ?></code>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const chatWindow = document.getElementById('chatWindow');
  const form = document.getElementById('aiChatForm');
  const input = document.getElementById('aiPromptInput');
  const typing = document.getElementById('typingIndicator');
  const contextSel = document.getElementById('aiTripContext');

  chatWindow.scrollTop = chatWindow.scrollHeight;

  document.querySelectorAll('.tg-chip-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      input.value = btn.textContent.trim();
      input.focus();
    });
  });

  function appendBubble(sender, text, meta = {}) {
    const wrap = document.createElement('div');
    wrap.className = 'mb-3 d-flex flex-column ' + (sender === 'user' ? 'align-items-end' : 'align-items-start');

    const bubble = document.createElement('div');
    bubble.className = 'tg-bubble ' + (sender === 'user' ? 'tg-bubble-user' : 'tg-bubble-assistant');

    if (sender === 'assistant') {
      const head = document.createElement('div');
      head.className = 'd-flex justify-content-between align-items-center gap-3 mb-1';
      const title = document.createElement('span');
      title.className = 'fw-semibold small text-tg-ocean';
      title.textContent = 'TravelGenie';
      const badge = document.createElement('span');
      badge.className = 'badge bg-light text-muted border rounded-pill';
      badge.style.fontSize = '0.68rem';
      badge.textContent = meta.mode_label || 'Rule-Based Demo';
      head.append(title, badge);
      bubble.appendChild(head);
    }

    const body = document.createElement('div');
    body.style.whiteSpace = 'pre-line';
    body.textContent = text;
    bubble.appendChild(body);

    if (sender === 'assistant' && meta.message_id) {
      const actions = document.createElement('div');
      actions.className = 'mt-2 pt-2 border-top d-flex flex-wrap gap-2';

      const saveBtn = document.createElement('button');
      saveBtn.type = 'button';
      saveBtn.className = 'btn btn-sm btn-outline-secondary rounded-pill py-0 px-2 tg-save-msg-btn';
      saveBtn.dataset.msgId = meta.message_id;
      saveBtn.innerHTML = '<i class="bi bi-bookmark me-1"></i> Save';
      actions.appendChild(saveBtn);

      if (meta.structured) {
        const createBtn = document.createElement('button');
        createBtn.type = 'button';
        createBtn.className = 'btn btn-sm btn-tg-primary rounded-pill py-0 px-3 tg-create-from-ai-btn';
        createBtn.dataset.msgId = meta.message_id;
        createBtn.innerHTML = '<i class="bi bi-calendar-plus me-1"></i> Create Trip From This Plan';
        actions.appendChild(createBtn);
      }
      bubble.appendChild(actions);
    }

    wrap.appendChild(bubble);
    chatWindow.appendChild(wrap);
    chatWindow.scrollTop = chatWindow.scrollHeight;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const prompt = input.value.trim();
    if (!prompt) return;

    appendBubble('user', prompt);
    input.value = '';
    typing.classList.remove('d-none');

    try {
      const res = await TravelGenie.apiFetch('api/assistant.php', {
        method: 'POST',
        body: JSON.stringify({
          action: 'send_prompt',
          prompt: prompt,
          trip_id: contextSel.value ? parseInt(contextSel.value, 10) : null
        })
      });
      appendBubble('assistant', res.reply_text, res);
    } catch (err) {
      TravelGenie.toast(err.message, 'danger');
    } finally {
      typing.classList.add('d-none');
    }
  });

  document.getElementById('clearChatBtn').addEventListener('click', async () => {
    if (!confirm('Clear your AI conversation history?')) return;
    try {
      await TravelGenie.apiFetch('api/assistant.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'clear_history' })
      });
      chatWindow.innerHTML = '';
      TravelGenie.toast('Conversation cleared.', 'info');
    } catch (err) {
      TravelGenie.toast(err.message, 'danger');
    }
  });

  chatWindow.addEventListener('click', async (e) => {
    const saveBtn = e.target.closest('.tg-save-msg-btn');
    if (saveBtn) {
      const id = parseInt(saveBtn.dataset.msgId, 10);
      try {
        await TravelGenie.apiFetch('api/assistant.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'save_message', message_id: id })
        });
        saveBtn.innerHTML = '<i class="bi bi-bookmark-check-fill text-success me-1"></i> Saved';
        TravelGenie.toast('Recommendation saved.', 'success');
      } catch (err) {
        TravelGenie.toast(err.message, 'danger');
      }
      return;
    }

    const createBtn = e.target.closest('.tg-create-from-ai-btn');
    if (createBtn) {
      const id = parseInt(createBtn.dataset.msgId, 10);
      createBtn.disabled = true;
      createBtn.textContent = 'Generating Trip...';
      try {
        const res = await TravelGenie.apiFetch('api/assistant.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'create_trip_from_plan', message_id: id })
        });
        window.location.href = res.redirect_url;
      } catch (err) {
        createBtn.disabled = false;
        createBtn.textContent = 'Create Trip From This Plan';
        TravelGenie.toast(err.message, 'danger');
      }
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
