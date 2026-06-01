import {COLLECTION_TYPES, PERMISSIONS, ROLES} from "./constants";

function disambiguateLabel(key, value) {
  switch (key) {
    case '':
      return `Tagged with ${value}`;
    default:
      return value;
  }
}

function isEmpty(value) {
  if (Array.isArray(value)) {
    return value.length === 0;
  } else {
    return value === '' || value == null;
  }
}

function ucfirst(word) {
  return word.charAt(0).toUpperCase() + word.substr(1);
}

function createObserver(inViewCallback = noop, newOptions = {}) {
  const defaultOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.1
  };

  return new IntersectionObserver(inViewCallback, Object.assign(defaultOptions, newOptions));
}

function onImageInView(entries, observer) {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      const element = entry.target;
      const imageSrc = element.getAttribute('data-src');

      element.removeAttribute('data-src');
      if (imageSrc !== null) {
        element.setAttribute('src', imageSrc);
      }

      observer.unobserve(element);
    }
  });
}

const showMessage = (title, message, type, delay=3000) => {
  new PNotify({
    title: title,
    icon: true,
    hide: true,
    delay: delay,
    text: message,
    type: type,
  });
};

const showConfirm = (title, message, callback, delay=3000) => {
  new PNotify({
    title: title,
    text: message,
    delay: delay,
    addclass: 'confirm_action',
    confirm: {
      confirm: true,
    },
    buttons: {
      closer: false,
      sticker: false
    }
  }).get().on('pnotify.confirm', callback);
};

const getCollectionType = (type, conditionType) => {
  if (type === 'manually') {
    return COLLECTION_TYPES.manual;
  }

  if (type === 'auto' && conditionType === 'sql') {
    return COLLECTION_TYPES.automatedSql;
  }

  if (type === 'auto' && conditionType === 'csv') {
    return COLLECTION_TYPES.automatedCsv;
  }

  return COLLECTION_TYPES.automated;
};

const isUserHasRole = (role) => {
  const user = window.user;
  if (user) {
    return user.hasRole(role);
  }

  return false;
};

const isUserHasPermission = (permission) => {
  const user = window.user;
  if (user) {
    return user.hasPermission(permission);
  }

  return false;
};

export {
  getCollectionType,
  createObserver,
  disambiguateLabel,
  isEmpty,
  onImageInView,
  ucfirst,
  showMessage,
  showConfirm,
  isUserHasPermission,
  isUserHasRole,
};